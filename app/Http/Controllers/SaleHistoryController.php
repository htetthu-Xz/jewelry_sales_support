<?php

namespace App\Http\Controllers;

use App\Services\SaleCustomerDetails;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

final class SaleHistoryController extends Controller
{
    private const ZONE = 'Asia/Yangon';
    private const PAGE_SIZE = 10;

    public function show(): Response
    {
        return response()->view('app', [
            'screen' => 'sales-history',
            'payload' => $this->results('', 'today', null, 1),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function search(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'query' => ['nullable', 'string', 'max:120'],
            'period' => ['required', 'in:today,yesterday,all,date'],
            'date' => ['exclude_unless:period,date', 'required', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before_or_equal:2099-12-31'],
            'page' => ['required', 'integer', 'between:1,100000'],
        ]);

        return response()->json($this->results(
            $filters['query'] ?? '', $filters['period'], $filters['date'] ?? null, $filters['page'],
        ))->header('Cache-Control', 'private, no-store');
    }

    private function results(string $term, string $period, ?string $date, int $page): array
    {
        $start = match ($period) {
            'today' => CarbonImmutable::today(self::ZONE),
            'yesterday' => CarbonImmutable::yesterday(self::ZONE),
            'date' => CarbonImmutable::parse($date, self::ZONE)->startOfDay(),
            default => null,
        };

        $query = \App\Services\SaleVisibility::query(request()->user());
        if ($start !== null) {
            $query->where('sold_at', '>=', $start->utc())
                ->where('sold_at', '<', $start->addDay()->utc());
        }
        if ($term !== '') {
            $pattern = '%'.strtr($term, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
            $phone = preg_match('/^[0-9၀-၉+().\s-]+$/uD', $term) === 1
                ? SaleCustomerDetails::phoneDigits($term) : '';
            $query->where(function (Builder $match) use ($pattern, $phone): void {
                $match->whereRaw("receipt_code LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("customer_name LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereExists(function (Builder $pieces) use ($pattern): void {
                        $pieces->selectRaw('1')->from('sale_pieces')
                            ->whereColumn('sale_pieces.sale_id', 'sales.id')
                            ->whereRaw("JSON_UNQUOTE(JSON_EXTRACT(snapshot, '$.name')) LIKE ? ESCAPE '!'", [$pattern]);
                    });
                if (strlen($phone) >= 3) {
                    $match->orWhere('customer_phone', 'like', '%'.$phone.'%');
                }
            });
        }

        $sales = $query->orderByDesc('sold_at')->orderByDesc('id')->paginate(
            self::PAGE_SIZE, ['id', 'receipt_code', 'sold_at', 'total_mmk', 'customer_name', 'customer_phone'], 'page', $page,
        );
        $items = DB::table('sale_pieces')->whereIn('sale_id', $sales->getCollection()->pluck('id'))
            ->groupBy('sale_id')->selectRaw('sale_id, COUNT(*) AS piece_count, MIN(id) AS first_piece')->get()->keyBy('sale_id');
        $names = DB::table('sale_pieces')->whereIn('id', $items->pluck('first_piece'))
            ->selectRaw("id, JSON_UNQUOTE(JSON_EXTRACT(snapshot, '$.name')) AS item_name")->pluck('item_name', 'id');

        return [
            'date' => $start?->toDateString(),
            'page' => $sales->currentPage(), 'lastPage' => $sales->lastPage(), 'total' => $sales->total(),
            'first' => $sales->firstItem(), 'last' => $sales->lastItem(),
            'rows' => $sales->getCollection()->map(function ($sale) use ($items, $names): array {
                $pieces = $items->get($sale->id);

                return [
                    'code' => $sale->receipt_code,
                    'soldAt' => CarbonImmutable::parse($sale->sold_at, 'UTC')->toIso8601String(),
                    'total' => (string) $sale->total_mmk,
                    'customer' => $sale->customer_name,
                    'phone' => SaleCustomerDetails::maskedPhone($sale->customer_phone),
                    'pieceCount' => (int) ($pieces->piece_count ?? 0),
                    'item' => $pieces ? $names->get($pieces->first_piece) : null,
                    'receipt' => route('sales.history.receipt', $sale->receipt_code, false),
                ];
            })->all(),
        ];
    }
}
