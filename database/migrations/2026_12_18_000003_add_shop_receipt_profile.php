<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shop_receipt_profiles', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->unsignedTinyInteger('id')->primary();
            $table->string('name', 120);
            $table->string('address', 240)->nullable();
            $table->string('phone', 60)->nullable();
        });

        Schema::table('sales', function (Blueprint $table): void {
            $table->json('shop_snapshot')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('sales', function (Blueprint $table): void {
            $table->dropColumn('shop_snapshot');
        });
        Schema::dropIfExists('shop_receipt_profiles');
    }
};
