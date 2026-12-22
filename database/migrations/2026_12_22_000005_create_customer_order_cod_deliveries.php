<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_order_cod_deliveries', function (Blueprint $table): void {
            $table->foreignId('acceptance_id')->primary()->constrained('customer_order_acceptances')->restrictOnDelete();
            $table->foreignId('dispatched_by')->constrained('users')->restrictOnDelete();
            $table->dateTime('dispatched_at');
            $table->foreignId('sale_id')->nullable()->unique()->constrained('sales')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_order_cod_deliveries');
    }
};
