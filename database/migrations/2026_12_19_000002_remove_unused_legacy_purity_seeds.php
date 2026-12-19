<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function (): void {
            $legacy = DB::table('purity_grades')->whereIn('code', ['14P', '14P2P']);
            $ids = (clone $legacy)->lockForUpdate()->pluck('id');

            foreach (['inventory_items', 'shop_daily_gold_rates', 'shop_gold_rate_fallbacks'] as $table) {
                if (DB::table($table)->whereIn('purity_grade_id', $ids)->exists()) {
                    throw new RuntimeException("Legacy purity grades are referenced by {$table}; no grades were removed.");
                }
            }

            $legacy->delete();
        });
    }

    public function down(): void
    {
        // Do not replay obsolete seeds or recreate identifiers after a rollback.
    }
};
