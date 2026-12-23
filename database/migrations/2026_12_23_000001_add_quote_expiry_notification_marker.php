<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customer_order_quotes', function (Blueprint $table): void {
            $table->dateTime('expiry_notification_queued_at')->nullable();
            $table->index(['expiry_notification_queued_at', 'expires_at'], 'quotes_expiry_notification_index');
        });
    }

    public function down(): void
    {
        Schema::table('customer_order_quotes', function (Blueprint $table): void {
            $table->dropIndex('quotes_expiry_notification_index');
            $table->dropColumn('expiry_notification_queued_at');
        });
    }
};
