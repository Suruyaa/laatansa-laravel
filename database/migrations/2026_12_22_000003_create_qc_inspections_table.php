<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('qc_inspections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->index('order_id');
            $table->foreignId('inspected_by')->constrained('users');
            $table->string('result', 30);
            $table->text('notes')->nullable();
            $table->dateTime('inspected_at')->useCurrent()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('qc_inspections');
    }
};
