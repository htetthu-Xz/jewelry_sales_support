<?php

namespace App\Http\Controllers;

use App\Services\ShopReceiptProfile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Arr;

final class ShopReceiptProfileController extends Controller
{
    public function show(Request $request, ShopReceiptProfile $profile): Response
    {
        $current = $profile->current();
        $old = Arr::only($request->session()->getOldInput(), ['name', 'address', 'phone']);

        return response()->view('app', ['screen' => 'shop-settings', 'shopName' => $current['name'] ?? null, 'payload' => [
            'profile' => $current,
            'wallets' => \App\Services\ShopWalletAccounts::all(),
            'walletSaved' => (bool) $request->session()->get('wallet_saved'),
            'form' => $old !== [] ? $old + ($current ?? []) : null,
            'saved' => (bool) $request->session()->get('shop_profile_saved'),
        ]])->header('Cache-Control', 'private, no-store');
    }

    public function wallets(Request $request): RedirectResponse
    {
        $input = $request->validate([
            'wavepay_name' => 'nullable|required_with:wavepay_number|string|max:120',
            'wavepay_number' => 'nullable|required_with:wavepay_name|string|max:60',
            'kbzpay_name' => 'nullable|required_with:kbzpay_number|string|max:120',
            'kbzpay_number' => 'nullable|required_with:kbzpay_name|string|max:60',
        ]);
        \App\Services\ShopWalletAccounts::save($input);
        return to_route('shop-settings.show')->with('wallet_saved', true);
    }

    public function update(Request $request, ShopReceiptProfile $profile): RedirectResponse
    {
        $profile->save($request->validate([
            'name' => ['required', 'string', 'max:120', 'not_regex:/[\r\n]/'],
            'address' => ['nullable', 'string', 'max:240'],
            'phone' => ['nullable', 'string', 'max:60', 'not_regex:/[\r\n]/'],
        ]));

        return to_route('shop-settings.show')->with('shop_profile_saved', true);
    }
}
