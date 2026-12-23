<?php

namespace App\Http\Controllers;

use App\Services\ShopReceiptProfile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

final class CustomerOrderController extends Controller
{
    public const SELECTION = 'customer.order_selection';

    public function show(Request $request, StorefrontController $catalog, ShopReceiptProfile $profiles): View
    {
        if (in_array($request->query('lang'), ['en', 'my'], true)) {
            $request->session()->put('customer.locale', $request->query('lang'));
        }

        $codes = $this->codes($request);
        $available = $catalog->orderablePieces($codes);

        return view('customer-order-review', [
            'my' => $request->session()->get('customer.locale') === 'my',
            'shopName' => $profiles->current()['name'] ?? 'Shwe Nadi Gold & Jewellery',
            'city' => $this->city(),
            'pieces' => array_map(fn ($code) => $available[$code] ?? ['code' => $code], $codes),
            'hasUnavailable' => count($codes) !== count($available),
            'verified' => $request->user()->hasVerifiedEmail(),
        ]);
    }

    public function add(Request $request, StorefrontController $catalog, string $code): RedirectResponse
    {
        abort_unless(isset($catalog->orderablePieces([$code])[$code]), 404);

        if (in_array($request->input('lang'), ['en', 'my'], true)) {
            $request->session()->put('customer.locale', $request->input('lang'));
        }

        $codes = $this->codes($request);
        if (! in_array($code, $codes, true)) {
            $request->session()->put(self::SELECTION, [...$codes, $code]);
        }

        $filters = array_filter($request->only(['type', 'gem', 'page']),
            fn ($value) => is_string($value) && preg_match('/^[a-z0-9_-]{1,40}$/D', $value));

        return redirect()->route('storefront.piece', ['code' => $code] + $filters)
            ->with('customer_order_added', true);
    }

    public function remove(Request $request, string $code): RedirectResponse
    {
        $request->session()->put(self::SELECTION, array_values(array_diff($this->codes($request), [$code])));

        return redirect()->route('customer.orders.review')->with('customer_order_removed', true);
    }

    public function store(Request $request, StorefrontController $catalog): RedirectResponse
    {
        if (! $request->user()->hasVerifiedEmail()) {
            $draft = array_filter($request->only(['phone', 'fulfilment', 'delivery_city', 'address']),
                fn ($value) => is_string($value) && mb_strlen($value) <= 500);

            return redirect()->route('customer.orders.review')
                ->with('customer_order_verification_required', true)->withInput($draft);
        }

        $city = $this->city();
        $values = $request->validate([
            'phone' => ['required', 'string', 'max:24', 'regex:/^(?=(?:\D*\d){7,15}\D*$)\+?[0-9 ()-]+$/D'],
            'fulfilment' => ['required', Rule::in(['pickup', 'cod'])],
            'delivery_city' => ['exclude_unless:fulfilment,cod', 'required', 'string', Rule::in([$city])],
            'address' => ['exclude_unless:fulfilment,cod', 'required', 'string', 'max:500'],
        ]);

        \App\Services\PickupOrderPolicy::expireDue((int)$request->user()->id);
        $codes = $this->codes($request);
        $reference = (string) Str::ulid();

        $result = DB::transaction(function () use ($catalog, $codes, $request, $values, $reference): int|array {
            $pieces = $catalog->orderablePieces($codes, lock: true);
            if ($codes === [] || count($pieces) !== count($codes)) {
                throw ValidationException::withMessages(['pieces' => 'Review your selection. Remove any unavailable pieces before requesting a quote.']);
            }

            // The inventory rows are already locked in item-code order. Read
            // current requests so a submission from another session cannot race this check.
            $pending = DB::table('customer_order_requests')
                ->where('customer_id', $request->user()->getKey())
                ->whereIn('status', ['requested', 'quoted', 'accepted'])
                ->where(function ($query) use ($codes): void {
                    foreach ($codes as $code) {
                        $query->orWhereJsonContains('pieces', ['code' => $code]);
                    }
                })
                ->lockForUpdate()->pluck('pieces');

            $duplicates = $pending->flatMap(fn ($snapshot) => json_decode($snapshot, true, flags: JSON_THROW_ON_ERROR))
                ->pluck('code')->intersect($codes)->unique()->values();
            if ($duplicates->isNotEmpty()) {
                return $duplicates->map(fn ($code) => $pieces[$code]['name'])->all();
            }

            $cod = $values['fulfilment'] === 'cod';
            return DB::table('customer_order_requests')->insertGetId([
                'reference' => $reference,
                'customer_id' => $request->user()->getKey(),
                'status' => 'requested',
                'pieces' => json_encode(array_map(fn ($code) => [
                    'code' => $code,
                    'name' => $pieces[$code]['name'],
                    'category' => $pieces[$code]['category'],
                    'stones' => $pieces[$code]['stones'],
                ], $codes), JSON_THROW_ON_ERROR),
                'contact_phone' => $values['phone'],
                'fulfilment' => $values['fulfilment'],
                'delivery_city' => $cod ? $values['delivery_city'] : null,
                'delivery_address' => $cod ? $values['address'] : null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }, attempts: 3);

        if (is_array($result)) {
            return redirect()->route('customer.orders.review')
                ->with('customer_order_duplicate', $result)
                ->withInput($values);
        }

        \App\Services\CustomerInbox::enqueue($request->user(), \App\Services\CustomerInbox::ORDER_RECEIVED, $reference);
        $request->session()->forget(self::SELECTION);

        return redirect()->route('customer.orders.review')->with('customer_order_submitted', $reference)
            ->with('customer_order_display_reference', \App\Services\OrderDisplayReference::fromId($result));
    }

    private function codes(Request $request): array
    {
        return (array) $request->session()->get(self::SELECTION, []);
    }

    private function city(): string
    {
        return (string) config('storefront.delivery_city');
    }
}
