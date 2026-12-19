<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sales', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->id();
            $table->char('receipt_code', 26)->unique();
            $table->foreignId('cashier_id')->constrained('users')->restrictOnDelete();
            $table->uuid('request_id');
            $table->char('request_hash', 64);
            $table->unique(['cashier_id', 'request_id']);
            $table->date('rate_date');
            $table->decimal('subtotal_mmk', 30, 0);
            $table->decimal('discount_mmk', 30, 0);
            $table->decimal('total_mmk', 30, 0);
            $table->timestamp('sold_at');
        });
        Schema::create('sale_pieces', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('sale_id')->constrained('sales')->restrictOnDelete();
            $table->foreignId('inventory_item_id')->unique()->constrained()->restrictOnDelete();
            $table->json('snapshot');
        });
        Schema::create('sale_payments', function (Blueprint $table): void {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('sale_id')->unique()->constrained('sales')->restrictOnDelete();
            $table->string('method', 24);
            $table->decimal('amount_mmk', 30, 0);
            $table->json('details');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sale_payments');
        Schema::dropIfExists('sale_pieces');
        Schema::dropIfExists('sales');
    }
};
