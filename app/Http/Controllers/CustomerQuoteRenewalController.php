<?php

namespace App\Http\Controllers;

use App\Services\AdminOrderQuote;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class CustomerQuoteRenewalController extends Controller
{
    public function store(Request $request, string $reference): RedirectResponse
    {
        $input = $request->validate(['version' => ['required', 'integer', 'between:1,4294967295']]);
        $result = DB::transaction(function () use ($request, $reference, $input): string {
            $order = DB::table('customer_order_requests')->where('reference', $reference)
                ->where('customer_id', $request->user()->id)->lockForUpdate()->first();
            abort_unless($order, 404);
            if (! $request->user()->hasVerifiedEmail()) {
                return 'verify';
            }
            $quote = AdminOrderQuote::latest((int) $order->id, true);
            if (! $quote || (int) $quote->version !== (int) $input['version'] || AdminOrderQuote::active($quote)) {
                return 'unavailable';
            }
            if ($order->status === 'requested') {
                return 'already';
            }
            if ($order->status !== 'quoted') {
                return 'unavailable';
            }

            DB::table('customer_order_requests')->where('id', $order->id)
                ->update(['status' => 'requested', 'updated_at' => now()]);
            return 'requested';
        }, 3);

        return redirect()->route('customer.orders.history.show', $reference)->with('quote_renewal', $result);
    }
}
