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

    public function purityGrade(): BelongsTo
    {
        return $this->belongsTo(PurityGrade::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
