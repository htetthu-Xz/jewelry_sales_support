<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class InventoryItem extends Model
{
    use SoftDeletes;

    protected $guarded = ['id', 'item_code', 'status', 'created_by', 'deleted_at'];

    protected function casts(): array
    {
        return ['intake_date' => 'date', 'photos' => 'array', 'gemstones' => 'array'];
    }


    public function scopeWithoutCustomerHold(\Illuminate\Database\Eloquent\Builder $query): \Illuminate\Database\Eloquent\Builder
    {
        return $query->whereNotExists(fn ($holds) => $holds->selectRaw('1')->from('customer_order_holds')
            ->whereColumn('customer_order_holds.inventory_item_id', 'inventory_items.id'));
    }

    public function purityGrade(): BelongsTo
    {
        return $this->belongsTo(PurityGrade::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
