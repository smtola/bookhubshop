<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('product_sets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('set_product_id')->constrained('products')->onDelete('cascade');
            $table->foreignId('item_product_id')->constrained('products')->onDelete('cascade');
            $table->integer('quantity')->default(1)->comment('Quantity of item_product_id in one set');
            $table->timestamps();
            
            // Ensure a product can only be linked once per set
            $table->unique(['set_product_id', 'item_product_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_sets');
    }
};
