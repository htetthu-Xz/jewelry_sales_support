<?php

namespace App\Http\Controllers;

use App\Services\AcceptCustomerQuote;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class CustomerQuoteAcceptanceController extends Controller
{
    public function store(Request $request, AcceptCustomerQuote $acceptance, string $reference): RedirectResponse
    {
        $input = $request->validate(['version' => ['required', 'integer', 'between:1,4294967295']]);
        $new = $acceptance->accept($request->user(), $reference, (int) $input['version']);

        return redirect()->route('customer.orders.history.show', $reference)->with('quote_accepted', $new);
    }
}
