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
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            
            // Invoice reference number
            $table->string('invoice_number')->unique();

            // Customer Details
            $table->string('customer_name')->nullable();
            $table->string('customer_phone')->nullable();
            $table->string('customer_email')->nullable();
            $table->text('customer_address')->nullable();

            // Financial Fields
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->decimal('discount', 12, 2)->default(0);
            $table->decimal('tax', 12, 2)->default(0);
            $table->decimal('total_amount', 12, 2)->default(0);

            // Payment
            $table->enum('payment_method', ['CASH', 'ABA', 'ACLEDA', 'OTHER'])
                  ->default('CASH');

            $table->enum('payment_status', [
                'PAID',
                'UNPAID',
                'FAILED'
            ])->default('UNPAID');

            $table->text('payment_data')->nullable();
            
            // Additional
            $table->date('invoice_date')->nullable();
            $table->date('paid_at')->nullable();
            
            $table->text('note')->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};
