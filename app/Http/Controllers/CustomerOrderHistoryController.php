<?php

namespace App\Http\Controllers;

use App\Services\ShopReceiptProfile;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

final class CustomerOrderHistoryController extends Controller
{
    public function show(Request $request, ShopReceiptProfile $profiles, StorefrontController $catalog, ?string $reference = null): \Illuminate\Http\Response
    {
        $lang = $request->query('lang');
        if (in_array($lang, ['en', 'my'], true)) {
            $request->session()->put('customer.locale', $lang);
        }

        \App\Services\PickupOrderPolicy::expireDue((int)$request->user()->id);
        $owned = DB::table('customer_order_requests')->where('customer_order_requests.customer_id', $request->user()->getKey())
            ->leftJoin('customer_order_acceptances as a', function ($join) {$join->on('a.order_id','=','customer_order_requests.id')->whereNull('a.retired_at');})
            ->leftJoin('customer_order_cod_deliveries as d', 'd.acceptance_id', '=', 'a.id')
            ->select('customer_order_requests.*', 'a.due_at as cod_due', 'd.dispatched_at as cod_dispatched', 'd.sale_id as cod_sale')
            ->addSelect(['latest_expiry' => \App\Services\AdminOrderQuote::latestExpiry('customer_order_requests.id')]);
        $orders = (clone $owned)->orderByDesc('customer_order_requests.created_at')->orderByDesc('customer_order_requests.id')->simplePaginate(8);
        $selected = $reference === null
            ? $orders->first()
            : (clone $owned)->where('customer_order_requests.reference', $reference)->first();
        abort_if($reference !== null && ! $selected, 404);

        foreach ([...$orders->items(), $selected] as $order) {
            if ($order && ! is_array($order->pieces)) {
                $order->display_reference = \App\Services\OrderDisplayReference::fromId((int) $order->id);
                $order->display_status = $order->status === 'quoted' && $order->latest_expiry
                    && !CarbonImmutable::parse($order->latest_expiry, config('app.timezone'))->isFuture()
                    ? 'expired' : $order->status;
                if ($order->status === 'accepted' && $order->fulfilment === 'cod') {
                    $order->display_status = $order->cod_sale ? 'delivered'
                        : ($order->cod_due && ! CarbonImmutable::parse($order->cod_due, 'UTC')->isFuture()
                            ? 'overdue' : ($order->cod_dispatched ? 'dispatched' : 'accepted'));
                }
                if ($order->status === 'accepted' && $order->fulfilment === 'pickup') {
                    $a = DB::table('customer_order_acceptances')->where('order_id', $order->id)->whereNull('retired_at')->first();
                    if ($a) {
                        $state = \App\Services\CompletePickupPayment::state($a);
                        $order->display_status = $state['status']==='accepted' && in_array($state['stock'],['blocked','unavailable'],true) ? 'payment_blocked' : $state['status'];
                    }
                }
                $order->pieces = json_decode($order->pieces, true, flags: JSON_THROW_ON_ERROR);
                $order->yangon = CarbonImmutable::parse($order->created_at, config('app.timezone'))->setTimezone('Asia/Yangon')
                    ->format('d M Y · g:i A');
            }
        }

        $pieces = collect($orders->items())->push($selected)->filter()->flatMap(fn ($row) => $row->pieces);
        $photos = $catalog->orderablePieces($pieces->pluck('code')->filter()->unique()->values()->all(), includeHeldPhotos: true);

        $acceptance = $selected
            ? DB::table('customer_order_acceptances')->where('order_id', $selected->id)->whereNull('retired_at')->first() : null;
        $quote = $acceptance ? DB::table('customer_order_quotes')->where('order_id', $selected->id)->find($acceptance->quote_id)
            : ($selected ? \App\Services\AdminOrderQuote::latest((int) $selected->id) : null);
        $pickup = $acceptance && $selected->fulfilment === 'pickup' ? \App\Services\CompletePickupPayment::state($acceptance) : null;
        $saleId = $selected?->cod_sale ?? (($pickup['pickup'] ?? null)?->sale_id);
        $paid = $saleId ? app(\App\Services\SaleReceiptPayload::class)->fromSale(DB::table('sales')->find($saleId)) : null;
        if ($acceptance) {
            $deadline = CarbonImmutable::parse($acceptance->due_at, config('app.timezone'));
            $acceptance->overdue = ! $deadline->isFuture();
            $acceptance->dueYangon = $deadline->setTimezone('Asia/Yangon')->format('d M Y · g:i A');
            $acceptance->acceptedYangon = CarbonImmutable::parse($acceptance->accepted_at, config('app.timezone'))->setTimezone('Asia/Yangon')->format('d M Y · g:i A');
            $acceptance->shop = json_decode($acceptance->shop_snapshot, true, flags: JSON_THROW_ON_ERROR);
        }
        if ($quote) {
            $quote->active = $selected->status === 'quoted' && \App\Services\AdminOrderQuote::active($quote);
            $quote->yangon = CarbonImmutable::parse($quote->expires_at, config('app.timezone'))->setTimezone('Asia/Yangon')
                ->format('d M Y · g:i A');
            $quote->details = json_decode($quote->snapshot, true, flags: JSON_THROW_ON_ERROR);
        }

        return response()->view('customer-order-history', [
            'quote' => $quote, 'acceptance' => $acceptance, 'paid' => $paid,
            'cancel' => $selected ? \App\Services\OrderExceptions::cancellation($selected->id) : null,
            'events' => $selected ? \App\Services\OrderExceptions::events($selected->id) : [],
            'pickup' => $pickup, 'wallets' => $pickup ? \App\Services\ShopWalletAccounts::all() : [],
            'my' => $request->session()->get('customer.locale') === 'my',
            'shopName' => $profiles->current()['name'] ?? 'Shwe Nadi Gold & Jewellery',
            'orders' => $orders,
            'selected' => $selected,
            'photos' => $photos,
        ])->header('Cache-Control', 'private, no-store');
    }
}
