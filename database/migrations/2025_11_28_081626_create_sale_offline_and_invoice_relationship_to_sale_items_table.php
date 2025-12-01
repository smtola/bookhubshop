<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sale_items', function (Blueprint $table) {
            // Only add columns if they don't already exist
            if (!Schema::hasColumn('sale_items', 'sale_offline_id')) {
                $table->foreignId('sale_offline_id')
                    ->nullable()
                    ->constrained('sale_offlines')
                    ->onDelete('cascade');
            }

            if (!Schema::hasColumn('sale_items', 'invoice_id')) {
                $table->foreignId('invoice_id')
                    ->nullable()
                    ->constrained('invoices')
                    ->onDelete('cascade');
            }
        });
    }

    public function down(): void
    {
        Schema::table('sale_items', function (Blueprint $table) {
            if (Schema::hasColumn('sale_items', 'sale_offline_id')) {
                $table->dropForeign(['sale_offline_id']);
                $table->dropColumn('sale_offline_id');
            }

            if (Schema::hasColumn('sale_items', 'invoice_id')) {
                $table->dropForeign(['invoice_id']);
                $table->dropColumn('invoice_id');
            }
        });
    }
};
