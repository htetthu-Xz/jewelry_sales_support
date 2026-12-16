<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purity_grades', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 32)->unique();
            $table->string('label_en', 80);
            $table->string('label_my', 80);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('inventory_items', function (Blueprint $table): void {
            $table->id();
            $table->string('item_code', 32)->unique();
            $table->string('name', 160);
            $table->string('category', 32)->index();
            $table->foreignId('purity_grade_id')->constrained('purity_grades')->restrictOnDelete();
            $table->date('intake_date');
            $table->string('source', 16);
            $table->unsignedBigInteger('gross_weight_hundredths');
            $table->string('status', 16)->default('available');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->index(['purity_grade_id', 'category']);
        });

        $now = now();
        DB::table('purity_grades')->insert([
            ['code' => '16P', 'label_en' => '16 Pae', 'label_my' => '၁၆ ပဲ', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['code' => '15P', 'label_en' => '15 Pae', 'label_my' => '၁၅ ပဲ', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['code' => '14P2P', 'label_en' => '14 Pae 2 Pya', 'label_my' => '၁၄ ပဲ ၂ ပြား', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['code' => '14P', 'label_en' => '14 Pae', 'label_my' => '၁၄ ပဲ', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_items');
        Schema::dropIfExists('purity_grades');
    }
};
