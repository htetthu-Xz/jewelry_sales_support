<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users',function(Blueprint $table){
            $table->string('internal_role',16)->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('must_change_password')->default(false);
            $table->unsignedInteger('auth_version')->default(0);
        });
        Schema::create('internal_account_events',function(Blueprint $table){
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->string('action',32);
            $table->json('details');
            $table->dateTime('created_at');
        });
    }
    public function down(): void
    {
        throw new RuntimeException('Internal-account security and audit history must not be removed by rollback.');
    }
};
