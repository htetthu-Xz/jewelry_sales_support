<?php

namespace App\Http\Controllers;

use App\Models\InventoryItem;
use App\Services\DashboardSales;
use App\Services\ReferenceGoldRates;
use App\Services\ShopGoldRates;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function refresh(ReferenceGoldRates $goldRates): JsonResponse
    {
        return response()->json($goldRates->refresh());
    }

    public function __invoke(ReferenceGoldRates $goldRates, ShopGoldRates $shopRates, DashboardSales $sales): View
    {
        $today = CarbonImmutable::now('Asia/Yangon')->startOfDay();
        $startUtc = $today->setTimezone('UTC');
        $endUtc = $today->addDay()->setTimezone('UTC');

        return view('app', ['screen' => 'dashboard', 'payload' => [
            'available' => InventoryItem::query()->where('status', 'available')->withoutCustomerHold()->count(),
            'unavailable' => InventoryItem::query()->where('status', 'unavailable')->count(),
            'newToday' => InventoryItem::query()->where('created_at', '>=', $startUtc)
                ->where('created_at', '<', $endUtc)->count(),
            'sales' => $sales->overview($today,request()->user()),
            'passwordSaved'=>(bool) request()->session()->get('internal_password_saved'),
            'goldRates' => $goldRates->get(),
            'missingShopGrades' => $shopRates->missingShopGrades($today),
        ]]);
    }
}
