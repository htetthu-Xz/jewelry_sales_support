<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('inventory_items', function (Blueprint $table): void {
            $table->string('piece_type', 16)->default('plain_gold');
            $table->unsignedBigInteger('net_gold_weight_hundredths')->nullable();
            $table->json('gemstones')->nullable();
            $table->json('photos')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('inventory_items', fn (Blueprint $table) =>
            $table->dropColumn(['piece_type', 'net_gold_weight_hundredths', 'gemstones', 'photos']));
    }
};
