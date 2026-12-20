<?php

namespace App\Http\Controllers;

use App\Services\InventoryComposition;
use App\Services\PostSale;
use App\Services\SaleCustomerDetails;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

final class SaleCheckoutController extends Controller
{
    public function confirm(Request $request, PostSale $sale): JsonResponse
    {
        $amount = ['required', 'string', 'regex:/^(?:0|[1-9][0-9]{0,29})$/D'];
        $data = $request->validate([
            'request_id' => ['required', 'uuid'],
            'rate_date' => ['required', 'date_format:Y-m-d'],
            'expected_total' => $amount,
            'discount' => $amount,
            'customer' => ['sometimes', 'array:name,phone'],
            'customer.name' => ['nullable', 'string', 'max:120', 'not_regex:/[\r\n]/'],
            'customer.phone' => ['bail', 'nullable', 'string', 'max:32', 'regex:/^\+?[0-9၀-၉(). -]+$/uD',
                function (string $attribute, string $value, \Closure $fail): void {
                    $length = strlen(SaleCustomerDetails::phoneDigits($value));
                    if ($length < 6 || $length > 20) {
                        $fail('Enter a phone number with 6 to 20 digits.');
                    }
                },
            ],
            'payment' => ['required', 'array:method,received'],
            'payment.method' => ['required', 'in:cash'],
            'payment.received' => $amount,
            'items' => ['required', 'array', 'list', 'min:1'],
            'items.*' => ['required', 'array:code,grade,gross,wastage,workmanship,rate,source,composition'],
            'items.*.code' => ['required', 'string', 'distinct:strict', 'regex:/^JSS-[0-9A-F]{12}$/D'],
            'items.*.grade' => ['required', 'integer', 'min:1'],
            'items.*.gross' => ['required', 'integer', 'between:1,127999999999999'],
            'items.*.wastage' => ['required', 'integer', 'between:0,12799'],
            'items.*.workmanship' => ['required', 'string', 'regex:/^(?:0|[1-9][0-9]{0,8})$/D'],
            'items.*.rate' => ['required', 'string', 'regex:/^[1-9][0-9]{0,11}$/D'],
            'items.*.source' => ['required', 'in:shop,setlive'],
            'items.*.composition' => ['sometimes', 'required', 'array:net,gemstones'],
            'items.*.composition.net' => ['required_with:items.*.composition', 'integer', 'between:1,127999999999999'],
            'items.*.composition.gemstones' => ['required_with:items.*.composition', 'array', 'list', 'min:1', 'max:24'],
            'items.*.composition.gemstones.*' => ['required', 'array:type,quantity,value'],
            'items.*.composition.gemstones.*.type' => ['required', 'string', Rule::in(InventoryComposition::STONES)],
            'items.*.composition.gemstones.*.quantity' => ['required', 'integer', 'between:1,9999'],
            'items.*.composition.gemstones.*.value' => ['required', 'integer', 'between:0,999999999'],
        ]);

        // Normalize before hashing so optional blanks and formatted phone numbers retry consistently.
        $customer = $data['customer'] ?? [];
        unset($data['customer']);
        $name = $customer['name'] ?? null;
        $phone = isset($customer['phone']) ? SaleCustomerDetails::phoneDigits($customer['phone']) : null;
        if ($name !== null || $phone !== null) {
            $data['customer'] = ['name' => $name, 'phone' => $phone];
        }

        $receipt = $sale->confirm((int) $request->user()->id, $data);

        return response()->json(['receipt' => route('sales.receipt', $receipt, false)])
            ->header('Cache-Control', 'no-store');
    }

    public function receipt(string $code): Response
    {
        return $this->renderReceipt($code, 'sale-receipt');
    }

    public function historyReceipt(string $code): Response
    {
        return $this->renderReceipt($code, 'sale-history-receipt');
    }

    private function renderReceipt(string $code, string $screen): Response
    {
        $sale = DB::table('sales')->where('receipt_code', $code)->first();
        abort_unless($sale, 404);

        $payment = DB::table('sale_payments')->where('sale_id', $sale->id)->first();
        $lines = DB::table('sale_pieces')->where('sale_id', $sale->id)->orderBy('id')->pluck('snapshot')
            ->map(fn ($value) => json_decode($value, true, flags: JSON_THROW_ON_ERROR))->all();

        return response()->view('app', ['screen' => $screen, 'payload' => [
            'code' => $sale->receipt_code,
            'soldAt' => CarbonImmutable::parse($sale->sold_at, 'UTC')->toIso8601String(),
            'rateDate' => $sale->rate_date,
            'shop' => $sale->shop_snapshot === null ? null : json_decode($sale->shop_snapshot, true, flags: JSON_THROW_ON_ERROR),
            'subtotal' => $sale->subtotal_mmk, 'discount' => $sale->discount_mmk, 'total' => $sale->total_mmk,
            'items' => $lines,
            'payment' => ['method' => $payment->method, ...json_decode($payment->details, true, flags: JSON_THROW_ON_ERROR)],
        ]])->header('Cache-Control', 'private, no-store');
    }
}
