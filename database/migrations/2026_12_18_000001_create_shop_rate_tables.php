<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shop_daily_gold_rates', function (Blueprint $table): void {
            $table->foreignId('purity_grade_id')->constrained()->restrictOnDelete();
            $table->date('rate_date');
            $table->unsignedBigInteger('amount_mmk')->nullable();
            $table->timestamps();
            $table->primary(['rate_date', 'purity_grade_id']);
        });

        Schema::create('shop_gold_rate_fallbacks', function (Blueprint $table): void {
            $table->foreignId('purity_grade_id')->constrained()->restrictOnDelete();
            $table->string('series_code', 32)->nullable();
            $table->timestamps();
            $table->primary('purity_grade_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shop_gold_rate_fallbacks');
        Schema::dropIfExists('shop_daily_gold_rates');
    }
};
