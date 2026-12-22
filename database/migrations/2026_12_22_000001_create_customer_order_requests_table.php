<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_order_requests', function (Blueprint $table): void {
            $table->id();
            $table->ulid('reference')->unique();
            $table->foreignId('customer_id')->constrained('users')->restrictOnDelete();
            $table->string('status', 24)->default('requested');
            $table->json('pieces');
            $table->string('contact_phone', 24);
            $table->string('fulfilment', 12);
            $table->string('delivery_city', 100)->nullable();
            $table->text('delivery_address')->nullable();
            $table->timestamps();
            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_order_requests');
    }
};
