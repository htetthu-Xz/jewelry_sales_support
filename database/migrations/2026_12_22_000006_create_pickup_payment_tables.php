<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('shop_wallet_accounts', function (Blueprint $table) {
            $table->string('method', 24)->primary();
            $table->string('account_name', 120);
            $table->string('account_number', 60);
        });
        Schema::create('customer_order_pickups', function (Blueprint $table) {
            $table->foreignId('acceptance_id')->primary()->constrained('customer_order_acceptances')->restrictOnDelete();
            $table->foreignId('sale_id')->nullable()->unique()->constrained('sales')->restrictOnDelete();
            $table->foreignId('collected_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTime('collected_at')->nullable();
        });
        Schema::create('customer_order_wallet_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('acceptance_id')->constrained('customer_order_acceptances')->restrictOnDelete();
            $table->string('method', 24);
            $table->string('reference', 100);
            $table->unique(['method', 'reference']);
            $table->json('merchant_snapshot');
            $table->string('status', 24)->default('pending');
            $table->dateTime('submitted_at');
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTime('reviewed_at')->nullable();
            $table->string('reason', 350)->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_order_wallet_attempts');
        Schema::dropIfExists('customer_order_pickups');
        Schema::dropIfExists('shop_wallet_accounts');
    }
};
