<?php

namespace App\Http\Controllers;

use App\Models\PurityGrade;
use App\Services\ShopGoldRates;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ShopGoldRateController extends Controller
{
    public function show(ShopGoldRates $rates): View
    {
        return view('app', ['screen' => 'shop-rates', 'payload' => $rates->settings()]);
    }

    public function purities(ShopGoldRates $rates): View
    {
        return view('app', ['screen' => 'shop-rates-purities', 'payload' => ['purities' => $rates->purities()]]);
    }

    public function daily(Request $request, ShopGoldRates $rates): JsonResponse
    {
        $data = $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
            'rows' => ['required', 'array', 'list', 'min:1', 'max:50'],
            'rows.*' => ['required', 'array:grade,value'],
            'rows.*.grade' => ['required', 'integer', 'min:1', 'distinct'],
            'rows.*.value' => ['present', 'nullable', 'integer', 'between:1,999999999999'],
        ]);
        $rates->saveDaily($data['date'], $data['rows']);

        return $this->settingsJson($rates);
    }

    public function follow(Request $request, ShopGoldRates $rates): JsonResponse
    {
        $data = $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
            'grade' => ['required', 'integer', 'min:1'],
            'amount' => ['required', 'integer', 'between:1,999999999999'],
        ]);
        $rates->followLocal($data['date'], $data['grade'], $data['amount']);

        return $this->settingsJson($rates);
    }

    public function createPurity(Request $request, ShopGoldRates $rates): JsonResponse
    {
        $labels = $request->validate([
            'label_en' => ['required', 'string', 'max:80', 'not_regex:/[\r\n]/', 'unique:purity_grades,label_en'],
            'label_my' => ['required', 'string', 'max:80', 'not_regex:/[\r\n]/', 'unique:purity_grades,label_my'],
        ]);
        PurityGrade::query()->create($labels + ['code' => 'C-'.Str::ulid(), 'is_active' => true]);

        return response()->json(['purities' => $rates->purities()])->header('Cache-Control', 'no-store');
    }

    public function purityStatus(Request $request, PurityGrade $grade, ShopGoldRates $rates): JsonResponse
    {
        $data = $request->validate(['is_active' => ['required', 'boolean']]);
        $grade->update(['is_active' => $data['is_active']]);

        return response()->json(['purities' => $rates->purities()])->header('Cache-Control', 'no-store');
    }

    public function forSale(Request $request, ShopGoldRates $rates): JsonResponse
    {
        $data = $request->validate([
            'grades' => ['required', 'array', 'list', 'min:1', 'max:50'],
            'grades.*' => ['required', 'integer', 'min:1', 'distinct'],
        ]);

        return response()->json($rates->saleRates($data['grades']))->header('Cache-Control', 'no-store');
    }

    private function settingsJson(ShopGoldRates $rates): JsonResponse
    {
        return response()->json($rates->settings())->header('Cache-Control', 'no-store');
    }
}
