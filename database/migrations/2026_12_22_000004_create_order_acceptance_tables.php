<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_order_acceptances', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->unique()->constrained('customer_order_requests')->restrictOnDelete();
            $table->foreignId('quote_id')->unique()->constrained('customer_order_quotes')->restrictOnDelete();
            $table->json('shop_snapshot');
            $table->dateTime('accepted_at');
            $table->dateTime('due_at');
        });

        // Only active holds live here. Acceptance and quote records keep history.
        Schema::create('customer_order_holds', function (Blueprint $table): void {
            $table->foreignId('inventory_item_id')->primary()->constrained('inventory_items')->restrictOnDelete();
            $table->foreignId('acceptance_id')->constrained('customer_order_acceptances')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_order_holds');
        Schema::dropIfExists('customer_order_acceptances');
    }
};
