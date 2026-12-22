<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Preserve older acceptances and their payment/hold audit records.
        Schema::table('customer_order_acceptances', function (Blueprint $table) {
            $table->dateTime('retired_at')->nullable();
            $table->index('order_id', 'order_acceptances_order_idx');
        });
        Schema::table('customer_order_acceptances', function (Blueprint $table) {
            $table->dropUnique(['order_id']);
        });
        DB::statement('ALTER TABLE customer_order_acceptances ADD COLUMN active_order_id BIGINT UNSIGNED GENERATED ALWAYS AS (IF(retired_at IS NULL, order_id, NULL)) STORED, ADD UNIQUE INDEX order_acceptances_active_unique (active_order_id)');
        Schema::create('customer_order_cancellations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('customer_order_requests')->restrictOnDelete();
            $table->string('reason', 350);
            $table->string('status', 20)->default('pending');
            $table->dateTime('requested_at');
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTime('reviewed_at')->nullable();
            $table->string('decision_reason', 350)->nullable();
            $table->index(['order_id','status']);
        });
        Schema::create('customer_order_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('customer_order_requests')->restrictOnDelete();
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->string('kind', 40);
            $table->string('reason', 350);
            $table->json('details')->nullable();
            $table->dateTime('created_at');
            $table->index(['order_id','kind']);
        });
    }
    public function down(): void
    {
        throw new RuntimeException('Order exception history is intentionally retained; restore from a verified backup if required.');
    }
};
