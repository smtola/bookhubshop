<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Invoice extends Model
{
    use HasFactory;

    protected $fillable = [
        'invoice_number', 
        'customer_name', 
        'customer_phone', 
        'customer_address', 
        'subtotal', 
        'discount', 
        'tax', 
        'total_amount', 
        'payment_method', 
        'payment_status', 
        'payment_data',
        'invoice_date',
        'paid_at',
        'note'
    ];
    
    protected $casts = [
        'payment_data' => 'array',
        'subtotal'     => 'decimal:2',
        'discount'     => 'decimal:2',
        'tax'          => 'decimal:2',
        'total_amount' => 'decimal:2',
        'paid_at'      => 'datetime',
        'invoice_date' => 'datetime',
    ];

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }
}
