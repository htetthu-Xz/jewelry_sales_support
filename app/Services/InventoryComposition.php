<?php

namespace App\Services;

use App\Models\InventoryItem;
use App\Support\GrossWeight;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

final class InventoryComposition
{
    public const STONES = ['ruby', 'emerald', 'diamond', 'cats_eye', 'sapphire', 'zircon',
        'garnet', 'topaz', 'coral', 'pearl', 'jade', 'spinel', 'tourmaline', 'peridot', 'other'];

    public function validate(Request $request, int $gross): array
    {
        $data = $request->validate([
            'piece_type' => ['sometimes', Rule::in(['plain_gold', 'stone_set'])],
            'net.kyattha' => ['nullable', 'regex:/^(0|[1-9][0-9]{0,9})$/D'],
            'net.pae' => ['nullable', 'regex:/^(?:[0-9]|1[0-5])$/D'],
            'net.yway' => ['nullable', 'regex:/^[0-7](?:\.[0-9]{1,2})?$/D'],
            'gemstones' => ['required_if:piece_type,stone_set', 'array', 'list', 'min:1', 'max:24'],
            'gemstones.*' => ['required', 'array:type,quantity,carats,value,details'],
            'gemstones.*.type' => ['required', Rule::in(self::STONES)],
            'gemstones.*.quantity' => ['required', 'integer', 'min:1', 'max:9999'],
            'gemstones.*.carats' => ['nullable', 'regex:/^(?:0|[1-9][0-9]{0,5})(?:\.[0-9]{1,3})?$/D'],
            'gemstones.*.value' => ['nullable', 'regex:/^(0|[1-9][0-9]{0,8})$/D'],
            'gemstones.*.details' => ['nullable', 'string', 'max:400'],
            'keep_photos' => ['sometimes', 'array', 'list', 'max:6'],
            'keep_photos.*' => ['required', 'uuid', 'distinct'],
            'new_photos' => ['sometimes', 'array', 'list', 'max:6'],
            'new_photos.*' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096', 'dimensions:max_width=5000,max_height=5000'],
            'cover' => ['nullable', 'string', 'max:50'],
        ], [
            'net.*.regex' => 'inventory.gems.errorNet',
            'gemstones.required_if' => 'inventory.gems.errorStone',
            'gemstones.*.type.*' => 'inventory.gems.errorStone',
            'gemstones.*.quantity.*' => 'inventory.gems.errorQuantity',
            'gemstones.*.carats.*' => 'inventory.gems.errorCarats',
            'gemstones.*.value.*' => 'inventory.gems.errorValue',
            'gemstones.*.details.*' => 'inventory.gems.errorDetails',
            'new_photos.*.*' => 'inventory.gems.errorPhoto',
        ]);

        if (array_key_exists('piece_type', $data)) {
            $stoneSet = $data['piece_type'] === 'stone_set';
            $parts = $data['net'] ?? [];
            $net = null;
            if ($stoneSet && array_filter($parts, fn ($value) => $value !== null) !== []) {
                try {
                    $net = GrossWeight::toHundredths((string) ($parts['kyattha'] ?? '0'), (string) ($parts['pae'] ?? '0'), (string) ($parts['yway'] ?? '0'));
                } catch (InvalidArgumentException) {
                    throw ValidationException::withMessages(['net.yway' => 'inventory.gems.errorNet']);
                }
                if ($net > $gross) {
                    throw ValidationException::withMessages(['net.yway' => 'inventory.gems.errorNetExceeds']);
                }
            }
            $data['attributes'] = [
                'piece_type' => $data['piece_type'],
                'net_gold_weight_hundredths' => $net,
                'gemstones' => $stoneSet ? array_map(fn ($row) => [
                    'type' => $row['type'], 'quantity' => (int) $row['quantity'],
                    'carats' => $row['carats'] ?? null,
                    'value' => isset($row['value']) ? (int) $row['value'] : null,
                    'details' => $row['details'] ?? null,
                ], $data['gemstones']) : null,
            ];
        }

        return $data;
    }

    public function persist(array $data, callable $apply): InventoryItem
    {
        $written = [];
        try {
            return DB::transaction(function () use ($data, $apply, &$written): InventoryItem {
                $item = $apply($data['attributes'] ?? []);
                if (! array_key_exists('keep_photos', $data) && ! array_key_exists('new_photos', $data) && ! array_key_exists('cover', $data)) {
                    return $item;
                }
                $existing = array_column($item->photos ?? [], null, 'id');
                $keep = $data['keep_photos'] ?? [];
                $uploads = $data['new_photos'] ?? [];
                if (array_diff($keep, array_keys($existing)) || count($keep) + count($uploads) > 6) {
                    throw ValidationException::withMessages(['new_photos' => 'inventory.gems.errorPhotoCount']);
                }
                $photos = array_intersect_key($existing, array_flip($keep));
                $cover = $data['cover'] ?? null;
                if ($cover !== null && ! isset($photos[$cover]) && ! preg_match('/^new-[0-5]$/D', $cover)) {
                    throw ValidationException::withMessages(['new_photos' => 'inventory.gems.errorPhoto']);
                }
                foreach ($uploads as $i => $upload) {
                    $id = (string) Str::uuid();
                    $extension = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$upload->getMimeType()] ?? null;
                    if ($extension === null) {
                        throw ValidationException::withMessages(['new_photos' => 'inventory.gems.errorPhoto']);
                    }
                    $filename = $id.'.'.$extension;
                    $file = $upload->storeAs('inventory-photos', $filename, 'local');
                    if ($file === false) {
                        throw new RuntimeException('Could not save inventory photo.');
                    }
                    $written[] = $file;
                    $photos[$id] = ['id' => $id, 'path' => $file];
                    if ($cover === 'new-'.$i) {
                        $cover = $id;
                    }
                }
                $cover = isset($photos[$cover ?? '']) ? $cover : array_key_first($photos);
                foreach ($photos as $id => &$photo) {
                    $photo['cover'] = $id === $cover;
                }
                unset($photo);
                $item->forceFill(['photos' => array_values($photos)])->save();
                // Retain unlinked originals privately for recovery, but inaccessible through the app.
                return $item;
            });
        } catch (Throwable $error) {
            if ($written !== []) {
                Storage::disk('local')->delete($written);
            }
            throw $error;
        }
    }
}
