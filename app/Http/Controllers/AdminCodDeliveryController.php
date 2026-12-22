<?php

namespace App\Http\Controllers;

use App\Services\CompleteCodDelivery;
use App\Services\OrderDisplayReference;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

final class AdminCodDeliveryController extends Controller
{
    public function slip(Request $request, CompleteCodDelivery $cod, string $reference): Response
    {
        [$order, $acceptance] = $cod->accepted($reference);
        abort_if(DB::table('customer_order_cod_deliveries')->where('acceptance_id', $acceptance->id)->whereNotNull('sale_id')->exists(), 404);

        return response()->view('admin-cod-slip', [
            'order' => $order, 'acceptance' => $acceptance, 'quote' => $cod->quote($acceptance),
            'reference' => OrderDisplayReference::fromId((int) $order->id),
            'customer' => DB::table('users')->where('id', $order->customer_id)->value('name'),
            'shop' => json_decode($acceptance->shop_snapshot, true, flags: JSON_THROW_ON_ERROR),
            'due' => CarbonImmutable::parse($acceptance->due_at, 'UTC')->setTimezone('Asia/Yangon')->format('d M Y, g:i A'),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function dispatch(Request $request, CompleteCodDelivery $cod, string $reference): RedirectResponse
    {
        $input=$request->validate(['acceptance_id'=>'nullable|integer|min:1']);
        $changed = $cod->dispatch($request->user(), $reference,isset($input['acceptance_id'])?(int)$input['acceptance_id']:null);

        return redirect()->route('admin.orders.show', $reference)->with('cod_notice', $changed ? 'dispatched' : null);
    }

    public function complete(Request $request, CompleteCodDelivery $cod, string $reference): RedirectResponse
    {
        $input = $request->validate([
            'acceptance_id'=>'nullable|integer|min:1',
            'amount' => ['required', 'string', 'regex:/^[1-9][0-9]{0,29}$/D'],
        ]);
        $changed = $cod->settle($request->user(), $reference, $input['amount'],isset($input['acceptance_id'])?(int)$input['acceptance_id']:null);

        return redirect()->route('admin.orders.show', $reference)->with('cod_notice', $changed ? 'delivered' : null);
    }
}
