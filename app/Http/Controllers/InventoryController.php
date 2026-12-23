<?php

namespace App\Http\Controllers;

use App\Models\InventoryItem;
use App\Models\PurityGrade;
use App\Services\InventoryComposition;
use App\Support\GrossWeight;
use App\Support\ItemQr;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use InvalidArgumentException;

class InventoryController extends Controller
{
    private function options(): array
    {
        return [
            'categories' => config('inventory.categories'),
            'stoneTypes' => InventoryComposition::STONES,
            'grades' => PurityGrade::query()->where('is_active', true)->orderBy('id')->get(['id', 'code', 'label_en', 'label_my'])->toArray(),
        ];
    }

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:160'],
            'category' => ['nullable', Rule::in(config('inventory.categories'))],
            'grade' => ['nullable', 'integer', 'exists:purity_grades,id'],
            'status' => ['nullable', Rule::in(['available', 'unavailable', 'sold'])],
        ]);

        $items = InventoryItem::query()->with('purityGrade:id,code,label_en,label_my')
            ->addSelect(['reserved_item' => \Illuminate\Support\Facades\DB::table('customer_order_holds')->select('inventory_item_id')->whereColumn('inventory_item_id', 'inventory_items.id')])
            ->when($filters['q'] ?? null, function ($query, $value): void {
                $query->where(function ($query) use ($value): void {
                    $query->where('item_code', 'like', '%'.$value.'%')->orWhere('name', 'like', '%'.$value.'%');
                });
            })
            ->when($filters['category'] ?? null, fn ($query, $value) => $query->where('category', $value))
            ->when($filters['grade'] ?? null, fn ($query, $value) => $query->where('purity_grade_id', $value))
            ->when($filters['status'] ?? null, fn ($query, $value) => $query->where('status', $value))
            ->when(($filters['status'] ?? null) === 'available', fn ($query) => $query->withoutCustomerHold())
            ->when(empty($filters['status']), fn ($query) => $query->orderByRaw("CASE WHEN status = ? THEN 1 ELSE 0 END", ['sold']))
            ->latest('id')->paginate(10)->withQueryString();

        return view('app', ['screen' => 'inventory-list', 'payload' => array_merge($this->options(), [
            'filters' => $filters,
            'items' => $items->through(fn ($item) => [
                'code' => $item->item_code, 'name' => $item->name, 'category' => $item->category,
                'grade' => $item->purityGrade, 'weight' => GrossWeight::parts((int) $item->gross_weight_hundredths),
                'status' => $item->reserved_item ? 'reserved' : $item->status,
            ])->toArray(),
        ])]);
    }

    public function create(): View
    {
        return view('app', ['screen' => 'inventory-register', 'payload' => array_merge($this->options(), ['old' => old()])]);
    }

    public function store(Request $request, InventoryComposition $composition): RedirectResponse
    {
        $data = $this->validatedItem($request);

        $weight = $this->weight($data);
        $defaults = $this->saleDefaults($request, $data);

        $extra = $composition->validate($request, $weight);
        $item = $composition->persist($extra, fn (array $attributes) => tap((new InventoryItem)->forceFill([
            'item_code' => 'JSS-'.strtoupper(bin2hex(random_bytes(6))),
            'name' => $data['name'], 'category' => $data['category'],
            'purity_grade_id' => $data['purity_grade_id'], 'intake_date' => $data['intake_date'],
            'source' => $data['source'], 'gross_weight_hundredths' => $weight,
            'status' => 'available', 'created_by' => Auth::id(),
            ...$defaults, ...$attributes,
        ]), fn (InventoryItem $item) => $item->save()));
        return redirect()->route('inventory.show', $item->item_code)->with('inventory_notice', 'inventory.notice.created');
    }

    private function validatedItem(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'category' => ['required', Rule::in(config('inventory.categories'))],
            'purity_grade_id' => ['required', 'integer', Rule::exists('purity_grades', 'id')->where('is_active', true)],
            'intake_date' => ['required', 'date_format:Y-m-d'],
            'source' => ['required', Rule::in(['purchased', 'in_house'])],
            'kyattha' => ['required', 'regex:/^(0|[1-9][0-9]{0,9})$/D'],
            'pae' => ['required', 'regex:/^(?:[0-9]|1[0-5])$/D'],
            'yway' => ['required', 'regex:/^[0-7](?:\.[0-9]{1,2})?$/D'],
            'default_wastage_pae' => ['sometimes', 'nullable', 'regex:/^(?:[0-9]|1[0-5])$/D'],
            'default_wastage_yway' => ['sometimes', 'nullable', 'regex:/^[0-7](?:\.[0-9]{1,2})?$/D'],
            'default_workmanship_mmk' => ['sometimes', 'nullable', 'regex:/^(0|[1-9][0-9]{0,8})$/D'],
        ], [
            'name.required' => 'inventory.error.nameRequired',
            'name.string' => 'inventory.error.nameRequired',
            'name.max' => 'inventory.error.nameMax',
            'category.required' => 'inventory.error.category',
            'category.in' => 'inventory.error.category',
            'purity_grade_id.required' => 'inventory.error.purity',
            'purity_grade_id.integer' => 'inventory.error.purity',
            'purity_grade_id.exists' => 'inventory.error.purity',
            'intake_date.required' => 'inventory.error.intakeDate',
            'intake_date.date_format' => 'inventory.error.intakeDate',
            'source.required' => 'inventory.error.source',
            'source.in' => 'inventory.error.source',
            'kyattha.required' => 'inventory.error.kyattha',
            'kyattha.regex' => 'inventory.error.kyattha',
            'pae.required' => 'inventory.error.pae',
            'pae.regex' => 'inventory.error.pae',
            'yway.required' => 'inventory.error.yway',
            'yway.regex' => 'inventory.error.yway',
            'default_wastage_pae.regex' => 'inventory.error.defaultWastagePae',
            'default_wastage_yway.regex' => 'inventory.error.defaultWastageYway',
            'default_workmanship_mmk.regex' => 'inventory.error.defaultWorkmanship',
        ]);

    }

    private function weight(array $data): int
    {
        try {
            return GrossWeight::toHundredths($data['kyattha'], $data['pae'], $data['yway']);
        } catch (InvalidArgumentException) {
            throw ValidationException::withMessages(['yway' => 'inventory.error.weightPositive']);
        }
    }

    private function saleDefaults(Request $request, array $data): array
    {
        $defaults = [];
        if ($request->exists('default_wastage_pae') || $request->exists('default_wastage_yway')) {
            $pae = $data['default_wastage_pae'] ?? null;
            $yway = $data['default_wastage_yway'] ?? null;
            if ($pae === null && $yway === null) {
                $defaults['default_wastage_hundredths'] = null;
            } else {
                [$whole, $fraction] = array_pad(explode('.', $yway ?? '0', 2), 2, '');
                $defaults['default_wastage_hundredths'] = ((int) ($pae ?? '0') * 800)
                    + ((int) $whole * 100) + (int) str_pad($fraction, 2, '0');
            }
        }
        if ($request->exists('default_workmanship_mmk')) {
            $defaults['default_workmanship_mmk'] = ($data['default_workmanship_mmk'] ?? null) === null
                ? null : (int) $data['default_workmanship_mmk'];
        }

        return $defaults;
    }

    public function edit(string $code): View
    {
        $item = InventoryItem::query()->where('item_code', $code)->firstOrFail();

        abort_if($item->status === 'sold' || \App\Services\OrderStockHold::ids([$item->id]), 409);

        return view('app', ['screen' => 'inventory-edit', 'payload' => array_merge($this->options(), [
            'item' => array_merge($this->itemPayload($item), ['saleDefaults' => [
                'wastage' => $item->default_wastage_hundredths === null ? null : GrossWeight::parts((int) $item->default_wastage_hundredths),
                'workmanship' => $item->default_workmanship_mmk,
            ]]), 'old' => old(),
        ])]);
    }

    public function update(Request $request, string $code, InventoryComposition $composition): RedirectResponse
    {
        $data = $this->validatedItem($request);
        $weight = $this->weight($data);
        $defaults = $this->saleDefaults($request, $data);
        $status = $request->validate(['status' => ['required', Rule::in(['available', 'unavailable'])]], [
            'status.required' => 'inventory.error.status', 'status.in' => 'inventory.error.status',
        ])['status'];
        $extra = $composition->validate($request, $weight);
        $composition->persist($extra, fn (array $attributes) => tap($this->lockEditable($code)->forceFill([
            'name' => $data['name'], 'category' => $data['category'],
            'purity_grade_id' => $data['purity_grade_id'], 'intake_date' => $data['intake_date'],
            'source' => $data['source'], 'gross_weight_hundredths' => $weight, 'status' => $status,
            ...$defaults, ...$attributes,
        ]), fn (InventoryItem $item) => $item->save()));
        return redirect()->route('inventory.show', $code)->with('inventory_notice', 'inventory.notice.updated');
    }

    public function availability(Request $request, string $code): RedirectResponse
    {
        $status = $request->validate(['status' => ['required', Rule::in(['available', 'unavailable'])]])['status'];
        DB::transaction(fn () => $this->lockEditable($code)->forceFill(['status' => $status])->save());

        return redirect()->route('inventory.show', $code)->with('inventory_notice', 'inventory.notice.availability');
    }

    public function destroy(string $code): RedirectResponse
    {
        DB::transaction(fn () => $this->lockEditable($code)->delete());

        return redirect()->route('inventory.index')->with('inventory_notice', 'inventory.notice.deleted');
    }

    private function lockEditable(string $code): InventoryItem
    {
        $item = InventoryItem::query()->where('item_code', $code)->lockForUpdate()->firstOrFail();
        abort_if($item->status === 'sold' || \App\Services\OrderStockHold::ids([$item->id], true), 409);

        return $item;
    }

    private function itemPayload(InventoryItem $item): array
    {
        return [
            'code' => $item->item_code, 'name' => $item->name, 'category' => $item->category,
            'grade' => $item->purityGrade, 'purity_grade_id' => $item->purity_grade_id,
            'intakeDate' => $item->intake_date->format('Y-m-d'), 'source' => $item->source,
            'weight' => GrossWeight::parts((int) $item->gross_weight_hundredths),
            'saleDefaults' => [
                'wastage' => $item->default_wastage_hundredths === null ? null : GrossWeight::parts((int) $item->default_wastage_hundredths),
                'workmanship' => $item->default_workmanship_mmk,
            ],
            'piece_type' => $item->piece_type,
            'net' => $item->net_gold_weight_hundredths === null ? null : GrossWeight::parts((int) $item->net_gold_weight_hundredths),
            'gemstones' => $item->gemstones ?? [],
            'photos' => array_map(fn ($photo) => [
                'id' => $photo['id'], 'cover' => $photo['cover'],
                'url' => route('inventory.photo', ['code' => $item->item_code, 'photo' => $photo['id']], false),
            ], $item->photos ?? []),
            'status' => \App\Services\OrderStockHold::ids([$item->id]) ? 'reserved' : $item->status, 'creator' => $item->creator->name,
            'createdAt' => $item->created_at->toIso8601String(), 'updatedAt' => $item->updated_at->toIso8601String(),
        ];
    }

    public function show(string $code): View
    {
        $item = InventoryItem::query()->with(['purityGrade:id,code,label_en,label_my', 'creator:id,name'])->where('item_code', $code)->firstOrFail();

        return view('app', ['screen' => 'inventory-detail', 'payload' => [
            'item' => $this->itemPayload($item),
            'qrImage' => 'data:image/svg+xml;base64,'.base64_encode(ItemQr::svg($this->qrPayload($item))),
        ]]);
    }

    private function qrPayload(InventoryItem $item): string
    {
        $weight = GrossWeight::parts((int) $item->gross_weight_hundredths);

        return implode("\n", [$item->item_code, $item->name, $item->purityGrade->label_en.' / '.$item->purityGrade->label_my,
            $weight['kyattha'].' / '.$weight['pae'].' / '.$weight['yway'].' kyattha / pae / yway']);
    }

    public function photo(string $code, string $photo): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        $item = InventoryItem::query()->where('item_code', $code)->firstOrFail();
        $entry = array_column($item->photos ?? [], null, 'id')[$photo] ?? null;
        abort_unless($entry && Storage::disk('local')->exists($entry['path']), 404);
        return Storage::disk('local')->response($entry['path'], null, [
            'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function label(string $code): View
    {
        $item = InventoryItem::query()->with('purityGrade:id,label_en,label_my')->where('item_code', $code)->firstOrFail();

        return view('inventory-label', [
            'item' => $item,
            'qrImage' => 'data:image/svg+xml;base64,'.base64_encode(ItemQr::svg($this->qrPayload($item))),
            'weight' => GrossWeight::parts((int) $item->gross_weight_hundredths),
        ]);
    }
}
