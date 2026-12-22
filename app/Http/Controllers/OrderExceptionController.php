<?php

namespace App\Http\Controllers;

use App\Services\OrderExceptions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class OrderExceptionController extends Controller
{
    public function requestCancel(Request $request,OrderExceptions $service,string $reference): RedirectResponse
    {
        $input=$request->validate(['reason'=>'required|string|max:350']);
        $service->requestCancel($request->user(),$reference,$input['reason']);
        return to_route('customer.orders.history.show',$reference)->with('exception_notice','Cancellation request submitted.');
    }

    public function decide(Request $request,OrderExceptions $service,string $reference): RedirectResponse
    {
        $input=$request->validate(['cancellation_id'=>'required|integer|min:1','decision'=>'required|in:approve,reject','reason'=>'required|string|max:350','no_funds'=>'nullable|boolean','stock_safe'=>'nullable|boolean']);
        $service->decideCancel($request->user(),$reference,$input);
        return $this->done($reference);
    }

    public function paymentIssue(Request $request,OrderExceptions $service,string $reference): RedirectResponse
    {
        $input=$request->validate(['acceptance_id'=>'nullable|integer|min:1','decision'=>'required|in:flag,resolve','reason'=>'required|string|max:350','no_funds'=>'nullable|boolean']);
        $service->paymentIssueUpdate($request->user(),$reference,$input);
        return $this->done($reference);
    }

    public function close(Request $request,OrderExceptions $service,string $reference): RedirectResponse
    {
        $input=$request->validate(['acceptance_id'=>'nullable|integer|min:1','kind'=>'required|in:unavailable,payment_expired,delivery_failed','reason'=>'required|string|max:350','no_funds'=>'nullable|boolean','stock_safe'=>'nullable|boolean']);
        $service->close($request->user(),$reference,$input);
        return $this->done($reference);
    }

    public function delivery(Request $request,OrderExceptions $service,string $reference): RedirectResponse
    {
        $input=$request->validate(['acceptance_id'=>'nullable|integer|min:1','kind'=>'required|in:address,eta','reason'=>'required|string|max:350','eligible'=>'nullable|boolean','address'=>'required_if:kind,address|nullable|string|max:500','eta'=>'required_if:kind,eta|nullable|date_format:Y-m-d\TH:i']);
        $service->delivery($request->user(),$reference,$input);
        return $this->done($reference);
    }

    public function reopen(Request $request,OrderExceptions $service,string $reference): RedirectResponse
    {
        $input=$request->validate(['acceptance_id'=>'nullable|integer|min:1','fulfilment'=>'required|in:pickup,cod','reason'=>'required|string|max:350','eligible'=>'nullable|boolean','address'=>'required_if:fulfilment,cod|nullable|string|max:500','no_funds'=>'required|boolean','stock_safe'=>'required|boolean']);
        $service->reopen($request->user(),$reference,$input);
        return to_route('admin.orders.show',$reference)->with('exception_notice','Accepted quote retired. Prepare a new quote.');
    }
    private function done(string $reference): RedirectResponse
    {
        return to_route('admin.orders.show',$reference)->with('exception_notice','Order update saved.');
    }
}
