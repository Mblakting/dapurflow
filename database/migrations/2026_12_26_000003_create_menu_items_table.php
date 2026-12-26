<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('menu_items', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->enum('category', ['nasi_kotak', 'snack_box', 'prasmanan', 'tumpeng', 'minuman']);
            $table->decimal('selling_price', 14, 2);
            $table->unsignedInteger('min_order_qty')->default(10);
            $table->unsignedInteger('prep_lead_hours')->default(24);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('menu_items');
    }
};
