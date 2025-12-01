<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->enum('sale_type', ['individual', 'set'])->default('individual')->after('quantity_available');
            $table->integer('items_per_set')->default(1)->after('sale_type');
        });
        
        // Update existing records to have default values
        DB::table('products')->whereNull('sale_type')->update(['sale_type' => 'individual']);
        DB::table('products')->whereNull('items_per_set')->update(['items_per_set' => 1]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['sale_type', 'items_per_set']);
        });
    }
};
