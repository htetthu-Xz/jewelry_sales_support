<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inventory_items', function (Blueprint $table): void {
            $table->unsignedSmallInteger('default_wastage_hundredths')->nullable();
            $table->unsignedInteger('default_workmanship_mmk')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('inventory_items', function (Blueprint $table): void {
            $table->dropColumn(['default_wastage_hundredths', 'default_workmanship_mmk']);
        });
    }
};
