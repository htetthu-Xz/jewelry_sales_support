<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_order_quotes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->constrained('customer_order_requests')->restrictOnDelete();
            $table->foreignId('issued_by')->constrained('users')->restrictOnDelete();
            $table->unsignedInteger('version');
            $table->json('snapshot');
            $table->dateTime('issued_at');
            $table->dateTime('expires_at');
            $table->dateTime('email_sent_at')->nullable();
            $table->unique(['order_id', 'version']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_order_quotes');
    }
};
