<?php

namespace App\Http\Controllers;

use App\Models\InventoryItem;
use App\Services\ShopReceiptProfile;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class StorefrontController
{
    public function show(ShopReceiptProfile $profiles): View
    {
        $featured = [];
        foreach ($this->publicInventory()->cursor() as $item) {
            $gallery = $this->galleryPaths($item);
            if (! isset($gallery['cover'])) {
                continue;
            }
            $code = $item->item_code;
            $featured[] = [
                'name' => $item->name,
                'category' => $item->category,
                'stones' => $this->stoneTypes($item),
                'photo' => route('storefront.featured-photo', ['code' => $code], false),
                'detailUrl' => route('storefront.piece', ['code' => $code], false),
                'detailPhoto' => isset($gallery['detail'])
                    ? route('storefront.collection-photo', ['code' => $code, 'view' => 'detail'], false) : null,
            ];
            if (count($featured) === 3) {
                break;
            }
        }

        return $this->page($profiles, ['featuredJewellery' => $featured]);
    }

    public function nawarat(ShopReceiptProfile $profiles): View
    {
        return $this->page($profiles, ['isCollections'=>true,'nawarat'=>['gem'=>null]]);
    }

    public function nawaratDetail(ShopReceiptProfile $profiles,string $gem): View
    {
        return $this->page($profiles, ['isCollections'=>true,'nawarat'=>['gem'=>$gem]]);
    }

    public function photo(string $code): StreamedResponse
    {
        $item = $this->availableCollectionItem($code);
        $path = $this->coverPath($item);
        abort_unless($path, 404);

        return $this->streamPhoto($path);
    }

    public function collections(ShopReceiptProfile $profiles): View
    {
        $bannerCode = (string) config('storefront.collection_banner_code');
        $items = $this->publicInventory()->reorder()
            ->orderByRaw('CASE WHEN item_code = ? THEN 0 ELSE 1 END', [$bannerCode])
            ->orderByDesc('id')->cursor();
        $cards = [];
        $banner = null;
        foreach ($items as $item) {
            $code = $item->item_code;
            $gallery = $this->galleryPaths($item);
            if (! isset($gallery['cover'])) {
                continue;
            }
            if ($cards === [] && $code === config('storefront.collection_banner_code')) {
                $banner = '/storefront/pear-cut-diamond-banner.webp';
            }
            $cards[] = [
                'name' => $item->name,
                'category' => $item->category,
                'stones' => $this->stoneTypes($item),
                'photo' => route('storefront.collection-photo', ['code' => $code, 'view' => 'cover'], false),
                'detailUrl' => route('storefront.piece', ['code' => $code], false),
                'detailPhoto' => isset($gallery['detail'])
                    ? route('storefront.collection-photo', ['code' => $code, 'view' => 'detail'], false)
                    : null,
            ];
        }

        return $this->page($profiles, ['collectionItems' => $cards, 'collectionBanner' => $banner, 'isCollections' => true]);
    }

    public function piece(ShopReceiptProfile $profiles, string $code): View
    {
        $item = $this->availableCollectionItem($code);
        $gallery = $this->galleryPaths($item);
        abort_unless(isset($gallery['cover']), 404);

        return $this->page($profiles, [
            'isCollections' => true,
            'productDetail' => [
                'code' => $item->item_code,
                'name' => $item->name,
                'category' => $item->category,
                'stones' => $this->stoneTypes($item),
                'photos' => array_values(array_map(
                    fn (string $view) => route('storefront.collection-photo', ['code' => $code, 'view' => $view], false),
                    array_keys($gallery),
                )),
            ],
        ]);
    }

    public function collectionPhoto(string $code, string $view): StreamedResponse
    {
        $gallery = $this->galleryPaths($this->availableCollectionItem($code, allowHeld: true));
        abort_unless(isset($gallery[$view]), 404);

        return $this->streamPhoto($gallery[$view]);
    }

    /** @return array<string, array{code:string,name:string,category:string,stones:array,photo:string}> */
    public function orderablePieces(array $codes, bool $lock = false, bool $includeHeldPhotos = false): array
    {
        $published = array_values(array_unique($codes));
        if ($published === []) {
            return [];
        }

        $pieces = InventoryItem::query()->whereIn('item_code', $published)->where('status', 'available')
            ->when(! $lock && ! $includeHeldPhotos, fn ($query) => $query->withoutCustomerHold())
            ->orderBy('item_code')->when($lock, fn ($query) => $query->lockForUpdate())
            ->get(['id', 'item_code', 'name', 'category', 'photos', 'gemstones']);

        $orderable = [];
        $held = $lock && ! $includeHeldPhotos ? \App\Services\OrderStockHold::ids($pieces->modelKeys(), true) : [];
        foreach ($pieces as $piece) {
            if (!in_array((int) $piece->id, $held, true) && $this->coverPath($piece)) {
                $orderable[$piece->item_code] = [
                    'code' => $piece->item_code,
                    'name' => $piece->name,
                    'category' => $piece->category,
                    'stones' => $this->stoneTypes($piece),
                    'photo' => route('storefront.collection-photo', ['code' => $piece->item_code, 'view' => 'cover'], false),
                ];
            }
        }

        return $orderable;
    }

    private function availableCollectionItem(string $code, bool $allowHeld = false): InventoryItem
    {
        return InventoryItem::query()->where('item_code', $code)->where('status', 'available')
            ->when(! $allowHeld, fn ($query) => $query->withoutCustomerHold())
            ->firstOrFail(['item_code', 'name', 'category', 'photos', 'gemstones']);
    }

    private function galleryPaths(InventoryItem $item): array
    {
        if (! ($cover = $this->coverPath($item))) {
            return [];
        }

        $paths = [$cover];
        foreach ($item->photos ?? [] as $photo) {
            $path = $photo['path'] ?? null;
            if (! in_array($path, $paths, true) && $this->isPublicImage($path)) {
                $paths[] = $path;
                if (count($paths) === 3) {
                    break;
                }
            }
        }

        return array_combine(array_slice(['cover', 'detail', 'side'], 0, count($paths)), $paths);
    }

    private function stoneTypes(InventoryItem $item): array
    {
        return array_values(array_unique(array_filter(array_column($item->gemstones ?? [], 'type'), 'is_string')));
    }

    private function streamPhoto(string $path): StreamedResponse
    {
        return Storage::disk('local')->response($path, null, [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function publicInventory(): \Illuminate\Database\Eloquent\Builder
    {
        return InventoryItem::query()->where('status', 'available')->withoutCustomerHold()
            ->whereNotNull('photos')->orderByDesc('id');
    }

    private function page(ShopReceiptProfile $profiles, array $data): View
    {
        if (in_array(request()->query('lang'), ['en', 'my'], true)) {
            request()->session()->put('customer.locale', request()->query('lang'));
        }
        $profile = $profiles->current() ?? [];

        return view('storefront', $data + [
            'shopName' => $profile['name'] ?? 'Shwe Nadi Gold & Jewellery',
            'shopContact' => [
                'address' => trim((string) ($profile['address'] ?? '')),
                'phone' => trim((string) ($profile['phone'] ?? '')),
                'email' => filter_var(config('storefront.contact_email'), FILTER_VALIDATE_EMAIL) ?: '',
            ],
            'featuredJewellery' => [],
            'collectionItems' => [],
            'collectionBanner' => null,
            'productDetail' => null,
            'isCollections' => false,
            'nawarat' => null,
        ]);
    }

    private function isPublicImage(mixed $path): bool
    {
        return is_string($path) && preg_match('~^inventory-photos/[0-9a-f-]{36}\.(?:jpg|png|webp)$~D', $path) === 1
            && Storage::disk('local')->exists($path);
    }

    private function coverPath(InventoryItem $item): ?string
    {
        foreach ($item->photos ?? [] as $photo) {
            if (($photo['cover'] ?? false) === true && $this->isPublicImage($photo['path'] ?? null)) {
                return $photo['path'];
            }
        }

        return null;
    }
}
