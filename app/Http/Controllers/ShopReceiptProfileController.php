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
            'form' => $old !== [] ? $old + ($current ?? []) : null,
            'saved' => (bool) $request->session()->get('shop_profile_saved'),
        ]])->header('Cache-Control', 'private, no-store');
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
