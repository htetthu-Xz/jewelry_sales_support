<?php

namespace App\Http\Controllers;

use App\Services\AdminOrderQuote;
use App\Services\OrderDisplayReference;
use App\Services\ShopReceiptProfile;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

final class AdminOrderController extends Controller
{
    private const GROUPS = [
        'attention' => ['requested', 'payment_review', 'payment_expired', 'overdue', 'cancellation_pending', 'delivery_failed'],
        'progress' => ['quoted', 'accepted', 'scheduled', 'dispatched', 'ready_pickup'],
        'complete' => ['collected', 'delivered'],
        'closed' => ['expired', 'cancelled', 'closed', 'payment_closed', 'stock_closed'],
    ];

    public function index(Request $request, ShopReceiptProfile $profiles): Response
    {
        \App\Services\PickupOrderPolicy::expireDue();
        $filters = $request->validate([
            'group' => 'nullable|in:all,attention,progress,complete,closed',
            'status' => 'nullable|in:'.implode(',', array_merge(...array_values(self::GROUPS))),
            'period' => 'nullable|in:today,week,month',
            'q' => 'nullable|string|max:100',
        ]);
        $group = $filters['group'] ?? 'all';
        $status = $filters['status'] ?? null;
        $period = $filters['period'] ?? null;
        $term = trim($filters['q'] ?? '');
        if ($group !== 'all' && $status !== null && ! in_array($status, self::GROUPS[$group], true)) {
            $status = null;
        }
        $ordersWithExpiry = DB::table('customer_order_requests as o')
            ->select('o.*')->addSelect(['quote_expires' => AdminOrderQuote::latestExpiry('o.id')]);
        $base = DB::query()->fromSub($ordersWithExpiry, 'o')->join('users as u', 'u.id', '=', 'o.customer_id')
            ->leftJoin('customer_order_acceptances as a', function ($join) {$join->on('a.order_id','=','o.id')->whereNull('a.retired_at');})
            ->leftJoin('customer_order_cod_deliveries as d', 'd.acceptance_id', '=', 'a.id')
            ->leftJoin('customer_order_pickups as p', 'p.acceptance_id', '=', 'a.id')
            ->leftJoin('customer_order_wallet_attempts as w', function ($join) {
                $join->on('w.acceptance_id', '=', 'a.id')->whereRaw('w.id = (SELECT MAX(x.id) FROM customer_order_wallet_attempts x WHERE x.acceptance_id = a.id)');
            });
        $base->leftJoin('customer_order_cancellations as c',function($join){$join->on('c.order_id','=','o.id')->whereRaw('c.id = (SELECT MAX(y.id) FROM customer_order_cancellations y WHERE y.order_id=o.id)');});
        $shown = "CASE WHEN c.status = 'pending' THEN 'cancellation_pending' WHEN o.status = 'quoted' AND o.quote_expires <= ? THEN 'expired'
            WHEN o.status = 'accepted' AND o.fulfilment = 'cod' THEN CASE
                WHEN d.sale_id IS NOT NULL THEN 'delivered'
                WHEN a.due_at <= ? THEN 'overdue'
                WHEN d.dispatched_at IS NOT NULL THEN 'dispatched'
                ELSE 'scheduled' END
            WHEN o.status = 'accepted' AND o.fulfilment = 'pickup' THEN CASE
                WHEN p.sale_id IS NOT NULL THEN CASE WHEN p.collected_at IS NOT NULL THEN 'collected' ELSE 'ready_pickup' END
                WHEN w.status IN ('pending','unresolved') OR (SELECT e.kind FROM customer_order_events e WHERE e.order_id=o.id AND e.kind IN ('payment_issue','payment_reconciled') ORDER BY e.id DESC LIMIT 1) = 'payment_issue' THEN 'payment_review'
                WHEN a.due_at <= ? THEN 'payment_expired'
                ELSE 'accepted' END ELSE o.status END";
        $now = now();
        $query = clone $base;
        if ($term !== '') {
            $id = OrderDisplayReference::toId(strtoupper($term));
            $pattern = '%'.strtr($term, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
            $query->where(fn ($q) => $q->whereRaw("u.name LIKE ? ESCAPE '!'", [$pattern])
                ->when($id !== null, fn ($q) => $q->orWhere('o.id', $id)));
        }
        if ($period !== null) {
            $today = CarbonImmutable::now('Asia/Yangon')->startOfDay();
            $days = match ($period) { 'today' => 1, 'week' => 7, 'month' => 30 };
            $query->where('o.created_at', '>=', $today->subDays($days - 1)->utc())
                ->where('o.created_at', '<', $today->addDay()->utc());
        }
        // Counts reflect search/date, before narrowing to a workflow group or status.
        $counts = (clone $query)->selectRaw("$shown AS display_status, COUNT(*) AS total", [$now, $now, $now])
            ->groupBy('display_status')->pluck('total', 'display_status')->all();
        if ($status !== null) {
            $query->whereRaw("($shown) = ?", [$now, $now, $now, $status]);
        } elseif ($group !== 'all') {
            $members = self::GROUPS[$group];
            $marks = implode(',', array_fill(0, count($members), '?'));
            $query->whereRaw("($shown) IN ($marks)", [$now, $now, $now, ...$members]);
        }
        $orders = $query->select('o.id', 'o.reference', 'o.status', 'o.pieces', 'o.fulfilment', 'o.created_at', 'u.name')
            ->selectRaw("$shown AS display_status", [$now, $now, $now])
            ->orderByDesc($status === 'requested' ? 'o.updated_at' : 'o.created_at')->orderByDesc('o.id')->paginate(10)->withQueryString()
            ->through(fn ($order) => [
                'reference' => OrderDisplayReference::fromId((int) $order->id),
                'url' => route('admin.orders.show', $order->reference, false),
                'status' => $order->display_status, 'customer' => $order->name, 'fulfilment' => $order->fulfilment,
                'date' => $this->yangon($order->created_at),
                'pieces' => array_column(json_decode($order->pieces, true, flags: JSON_THROW_ON_ERROR), 'name'),
            ]);

        return $this->screen('admin-orders', $profiles, [
            'orders' => $orders, 'counts' => $counts, 'groups' => self::GROUPS,
            'group' => $group, 'status' => $status, 'period' => $period, 'query' => $term,
        ]);
    }

    public function show(Request $request, ShopReceiptProfile $profiles, AdminOrderQuote $quotes, StorefrontController $catalog, string $reference): Response
    {
        \App\Services\PickupOrderPolicy::expireDue();
        $order = DB::table('customer_order_requests')->where('reference', $reference)->first();
        abort_unless($order, 404);
        $customer = DB::table('users')->where('id', $order->customer_id)->first(['name', 'email_verified_at']);
        $latest = $quotes::latest((int) $order->id);
        $active = $order->status === 'quoted' && $quotes::active($latest);
        $acceptance = $order->status === 'accepted' ? DB::table('customer_order_acceptances')->where('order_id', $order->id)->whereNull('retired_at')->first() : null;
        $isCod = $acceptance && $order->fulfilment === 'cod';
        $delivery = $isCod ? DB::table('customer_order_cod_deliveries')->where('acceptance_id', $acceptance->id)->first() : null;
        $receipt = $delivery?->sale_id ? DB::table('sales')->where('id', $delivery->sale_id)->value('receipt_code') : null;
        $overdue = $isCod && ! CarbonImmutable::parse($acceptance->due_at, 'UTC')->isFuture() && ! $receipt;
        $codState = $isCod ? ($receipt ? 'delivered' : ($overdue ? 'overdue' : ($delivery ? 'dispatched' : 'scheduled'))) : null;
        $pickup = $acceptance && ! $isCod ? \App\Services\CompletePickupPayment::state($acceptance) : null;
        $pickupReceipt = $pickup && $pickup['pickup']?->sale_id ? DB::table('sales')->where('id', $pickup['pickup']->sale_id)->value('receipt_code') : null;
        $cancel = \App\Services\OrderExceptions::cancellation($order->id);
        $events = \App\Services\OrderExceptions::events($order->id);
        $paid = \App\Services\OrderExceptions::paid($acceptance);
        $revising = $active && $request->boolean('revise');
        $mayIssue = ($order->status === 'requested' || $revising) && $cancel?->status !== 'pending';
        $expired = $order->status === 'quoted' && $latest && ! $active;
        $snapshot = $latest ? json_decode($latest->snapshot, true, flags: JSON_THROW_ON_ERROR) : null;
        $pricing = $mayIssue ? $quotes->prepare($order) : null;
        $lines = $pricing['lines'] ?? $snapshot['items'] ?? json_decode($order->pieces, true, flags: JSON_THROW_ON_ERROR);
        $photos = $catalog->orderablePieces(array_column($lines, 'code'), includeHeldPhotos: (bool) $acceptance);
        foreach ($lines as &$line) {
            $line['photo'] = $photos[$line['code']]['photo'] ?? null;
            unset($line['composition']);
        }
        unset($line);

        return $this->screen('admin-order-detail', $profiles, [
            'reference' => OrderDisplayReference::fromId((int) $order->id), 'status' => $codState ?? $pickup['status'] ?? ($expired ? 'expired' : $order->status),
            'submitUrl' => route('admin.orders.quote', $reference, false),
            'customer' => $customer?->name, 'verified' => (bool) $customer?->email_verified_at,
            'phone' => $order->contact_phone, 'fulfilment' => $order->fulfilment,
            'city' => $order->delivery_city, 'address' => $order->delivery_address,
            'eligible' => $order->fulfilment !== 'cod' || ($order->delivery_city === config('storefront.delivery_city') && filled($order->delivery_address)),
            'mayIssue' => $mayIssue, 'revising' => $revising, 'ready' => (bool) ($pricing['ready'] ?? false),
            'key' => $pricing['key'] ?? '', 'rateDate' => $pricing['date'] ?? $snapshot['rateDate'] ?? null,
            'lines' => $lines, 'version' => (int) ($latest?->version ?? 0),
            'acceptedDue' => $acceptance ? $this->yangon($acceptance->due_at) : null,
            'expires' => $latest ? $this->yangon($latest->expires_at) : null,
            'active' => $active, 'totals' => $snapshot ? array_intersect_key($snapshot, array_flip(['subtotal','discount','total'])) : null,
            'cod' => $isCod ? [
                'dispatched' => (bool) $delivery, 'overdue' => $overdue,
                'slip' => route('admin.orders.cod.slip', $reference, false),
                'dispatch' => route('admin.orders.cod.dispatch', $reference, false),
                'complete' => route('admin.orders.cod.complete', $reference, false),
                'receipt' => $receipt ? route('sales.history.receipt', $receipt, false) : null,
            ] : null,
            'pickup' => $pickup ? [
                'status' => $pickup['status'], 'stock' => $pickup['stock'], 'attempt' => $pickup['attempt'], 'manualIssue'=>$pickup['manualIssue'],
                'receipt' => $pickupReceipt ? route('sales.history.receipt', $pickupReceipt, false) : null,
                'cash' => route('admin.orders.pickup.cash', $reference, false),
                'review' => route('admin.orders.pickup.review', $reference, false),
                'collect' => route('admin.orders.pickup.collect', $reference, false),
            ] : null,
            'exception' => [
                'orderStatus'=>$order->status,'cancellation'=>$cancel,'events'=>$events,'paid'=>$paid,
                'manualIssue'=>$pickup['manualIssue'] ?? null,
                'canFlagPayment'=>$pickup && !$paid && (in_array($pickup['stock'],['available','reserved'],true)||$pickup['manualIssue']),
                'paymentIssueUrl'=>route('admin.orders.payment-issue',$reference,false),
                'paymentUnresolved'=>($pickup['manualIssue'] ?? null) || in_array(($pickup['attempt'] ?? null)?->status,['pending','unresolved'],true),
                'activeAcceptance'=>$acceptance?->id, 'canRevise'=>$active && $cancel?->status !== 'pending',
                'canReopen'=>$acceptance && !$paid && !$delivery && !($pickup['overdue'] ?? false) && !($pickup['manualIssue'] ?? null) && !in_array(($pickup['attempt'] ?? null)?->status,['pending','unresolved'],true),
                'canCloseUnavailable'=>in_array($order->status,['requested','quoted'],true) && \App\Services\OrderExceptions::allUnavailable($order),
                'canCloseExpired'=>$pickup && $pickup['status']==='payment_expired',
                'canFailDelivery'=>$isCod && !$paid,
                'canEditAddress'=>$isCod && !$paid && !$delivery,
                'canUpdateEta'=>$isCod && !$paid,
                'cancelUrl'=>route('admin.orders.cancel',$reference,false),
                'closeUrl'=>route('admin.orders.close',$reference,false),
                'deliveryUrl'=>route('admin.orders.delivery',$reference,false),
                'reopenUrl'=>route('admin.orders.reopen',$reference,false),
            ],
            'exceptionNotice'=>$request->session()->get('exception_notice'),
            'pickupNotice' => $request->session()->get('pickup_notice'),
            'codNotice' => $request->session()->get('cod_notice'),
            'oldLines' => array_values(array_filter((array) old('lines', []), 'is_array')),
            'oldDiscount' => is_string(old('discount')) ? old('discount') : null,
            'oldCod' => old('cod_confirmed') === '1',
            'saved' => (bool) $request->session()->get('admin_order_quote_sent'),
        ]);
    }

    public function send(Request $request, AdminOrderQuote $quotes, string $reference): RedirectResponse
    {
        $input = $request->validate([
            'version' => 'required|integer|min:0',
            'revision_reason'=>'nullable|string|max:350',
            'pricing_key' => 'required|string|regex:/^[a-f0-9]{64}$/D',
            'discount' => ['required', 'string', 'regex:/^(?:0|[1-9][0-9]{0,11})$/D'],
            'cod_confirmed' => 'nullable|boolean',
            'lines' => 'required|array|list|min:1',
            'lines.*' => 'required|array:code,wastage,workmanship',
            'lines.*.code' => 'required|string|distinct:strict|regex:/^JSS-[A-F0-9]{12}$/D',
            'lines.*.wastage' => 'required|integer|between:0,12799',
            'lines.*.workmanship' => ['required', 'string', 'regex:/^(?:0|[1-9][0-9]{0,8})$/D'],
        ]);
        $quotes->issue($reference, $request->user(), $input + ['cod_confirmed' => false]);

        return redirect()->route('admin.orders.show', $reference)->with('admin_order_quote_sent', true);
    }

    private function screen(string $screen, ShopReceiptProfile $profiles, array $payload): Response
    {
        return response()->view('app', ['screen' => $screen, 'shopName' => $profiles->current()['name'] ?? null, 'payload' => $payload])
            ->header('Cache-Control', 'private, no-store');
    }

    private function yangon(string $value): string
    {
        return CarbonImmutable::parse($value, config('app.timezone'))->setTimezone('Asia/Yangon')->format('d M Y, g:i A');
    }
}
