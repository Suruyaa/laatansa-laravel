<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_code', 30)->unique();
            $table->string('queue_number', 30)->unique();
            $table->string('public_token', 64)->unique();
            $table->string('customer_name', 100);
            $table->string('customer_phone', 25)->nullable();
            $table->string('product_type', 100)->index();
            $table->text('specifications');
            $table->integer('quantity')->default(1);
            $table->text('notes')->nullable();
            $table->string('status', 30)->default('Menunggu Produksi')->index();
            $table->foreignId('created_by')->constrained('users');
            $table->dateTime('created_at')->useCurrent()->index();
            $table->dateTime('production_started_at')->nullable();
            $table->dateTime('updated_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
