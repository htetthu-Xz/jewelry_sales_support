<?php

namespace App\Http\Controllers;

use App\Services\CompletePickupPayment;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;

final class PickupPaymentController extends Controller
{
    public function submit(Request $request, CompletePickupPayment $service, string $reference): RedirectResponse
    {
        $input = $request->validate([
            'acceptance_id'=>'nullable|integer|min:1',
            'method' => 'required|in:wavepay,kbzpay',
            'merchant_key' => 'required|regex:/^[a-f0-9]{64}$/D',
            'transaction_reference' => 'required|string|regex:/^[a-zA-Z0-9][a-zA-Z0-9_-]{3,99}$/D',
        ]);
        $service->submit($request->user(), $reference, $input);
        return to_route('customer.orders.history.show', $reference)->with('pickup_notice', 'Reference submitted. The shop will verify payment.');
    }

    public function review(Request $request, CompletePickupPayment $service, string $reference): RedirectResponse
    {
        $input = $request->validate([
            'acceptance_id'=>'nullable|integer|min:1',
            'attempt_id' => 'required|integer|min:1',
            'decision' => 'required|in:verify,reject,unresolved',
            'amount' => ['required_if:decision,verify', 'nullable', 'string', 'regex:/^(0|[1-9][0-9]{0,29})$/D'],
            'reason' => 'required_unless:decision,verify|nullable|string|max:350',
            'no_funds' => 'nullable|boolean',
        ]);
        $changed = $service->review($request->user(), $reference, $input);
        return to_route('admin.orders.show', $reference)->with('pickup_notice', $changed ? 'Payment review saved.' : 'Payment already recorded.');
    }

    public function cash(Request $request, CompletePickupPayment $service, string $reference): RedirectResponse
    {
        $input = $request->validate(['acceptance_id'=>'nullable|integer|min:1','amount' => ['required','string','regex:/^(0|[1-9][0-9]{0,29})$/D']]);
        $changed = $service->settle($request->user(), $reference, $input);
        return to_route('admin.orders.show', $reference)->with('pickup_notice', $changed ? 'Cash received and collection recorded.' : 'Payment already recorded.');
    }

    public function collect(Request $request, CompletePickupPayment $service, string $reference): RedirectResponse
    {
        $input=$request->validate(['acceptance_id'=>'nullable|integer|min:1']);
        $changed = $service->collect($request->user(), $reference,isset($input['acceptance_id'])?(int)$input['acceptance_id']:null);
        return to_route('admin.orders.show', $reference)->with('pickup_notice', $changed ? 'Collection recorded.' : 'Already collected.');
    }
}
