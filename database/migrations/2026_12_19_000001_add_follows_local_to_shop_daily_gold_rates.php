<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shop_daily_gold_rates', function (Blueprint $table): void {
            $table->boolean('follows_local')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('shop_daily_gold_rates', function (Blueprint $table): void {
            $table->dropColumn('follows_local');
        });
    }
};
