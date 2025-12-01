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
        Schema::create('sale_offlines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('reference')->nullable();
            $table->decimal('subtotal',12,2)->default(0);
            $table->decimal('discount',12,2)->default(0);
            $table->integer('tax')->default(0);
            $table->decimal('total_amount',12,2)->default(0);
            $table->enum('payment_method',['ABA', 'ACLEDA', 'CASH'])->default('CASH');
            $table->enum('status',['បង់ប្រាក់រួច','មិនទាន់បង់ប្រាក់','បរាជ័យ'])->default('មិនទាន់បង់ប្រាក់');
            $table->date('sale_date')->nullable();
            $table->text('customer_info')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sale_offlines');
    }
};
