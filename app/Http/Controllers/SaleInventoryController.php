<?php

namespace App\Http\Controllers;

use App\Models\InventoryItem;
use App\Models\PurityGrade;
use App\Support\GrossWeight;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SaleInventoryController extends Controller
{
    public function show(): View
    {
        return view('app', ['screen' => 'sale-draft', 'payload' => [
            'categories' => config('inventory.categories'),
            'grades' => PurityGrade::query()->orderBy('id')->get(['id', 'label_en', 'label_my']),
        ]]);
    }

    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:160'],
            'category' => ['nullable', Rule::in(config('inventory.categories'))],
            'grade' => ['nullable', 'integer', 'min:1'],
            'page' => ['nullable', 'integer', 'min:1', 'max:1000000'],
        ]);

        $items = $this->available()
            ->when($filters['q'] ?? null, function (Builder $query, string $term): void {
                $pattern = '%'.strtr($term, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
                $query->where(fn (Builder $match) => $match
                    ->whereRaw("item_code like ? escape '!'", [$pattern])
                    ->orWhereRaw("name like ? escape '!'", [$pattern]));
            })
            ->when($filters['category'] ?? null, fn (Builder $query, $category) => $query->where('category', $category))
            ->when($filters['grade'] ?? null, fn (Builder $query, $grade) => $query->where('purity_grade_id', $grade))
            ->latest('id')->simplePaginate(20);

        return response()->json([
            'items' => $items->getCollection()->map($this->item(...))->values(),
            'hasMore' => $items->hasMorePages(),
        ])->header('Cache-Control', 'no-store');
    }

    public function lookup(string $code): JsonResponse
    {
        $item = $this->available()->where('item_code', $code)->firstOrFail();

        return response()->json($this->item($item, true))->header('Cache-Control', 'no-store');
    }

    private function available(): Builder
    {
        return InventoryItem::query()->where('status', 'available')->withoutCustomerHold()->with('purityGrade:id,label_en,label_my');
    }

    private function item(InventoryItem $item, bool $includeComposition = false): array
    {
        $data = [
            'code' => $item->item_code,
            'name' => $item->name,
            'category' => $item->category,
            'piece_type' => $item->piece_type,
            'grade' => $item->purityGrade->only(['id', 'label_en', 'label_my']),
            'weight' => GrossWeight::parts((int) $item->gross_weight_hundredths),
            'wastage' => $item->default_wastage_hundredths === null
                ? null : GrossWeight::parts((int) $item->default_wastage_hundredths),
            'workmanship' => $item->default_workmanship_mmk === null
                ? null : (int) $item->default_workmanship_mmk,
        ];

        if ($includeComposition && $item->piece_type === 'stone_set') {
            $data['net'] = $item->net_gold_weight_hundredths === null
                ? null : GrossWeight::parts((int) $item->net_gold_weight_hundredths);
            $data['gemstones'] = array_map(fn ($stone) => [
                'type' => $stone['type'],
                'quantity' => $stone['quantity'],
                'value' => $stone['value'],
            ], $item->gemstones ?? []);
        }

        return $data;
    }
}
