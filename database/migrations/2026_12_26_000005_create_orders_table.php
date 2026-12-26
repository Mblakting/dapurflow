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
            $table->string('order_code')->unique();
            $table->string('tracking_token', 40)->unique();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->date('event_date')->index();
            $table->time('event_time')->nullable();
            $table->text('delivery_address')->nullable();
            $table->enum('status', ['pending', 'confirmed', 'prepping', 'quality_check', 'ready', 'delivered', 'cancelled'])->index();
            $table->decimal('total_amount', 14, 2);
            $table->decimal('total_hpp', 14, 2);
            $table->timestamp('stock_deducted_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
