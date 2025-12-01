<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Sale extends Model
{
    use HasFactory;

    protected $fillable = ['customer_id', 'user_id', 'reference', 'subtotal', 'discount', 'delivery_fee', 'tax', 'total_amount', 'status', 'sale_date', 'customer_info','payment_method','remark','created_at'];

    protected $attributes = [
        'delivery_fee' => 0,
    ];

    protected $casts = [
        'sale_date' => 'date',
        'total_amount' => 'decimal:2',
        'subtotal' => 'decimal:2',
        'discount' => 'decimal:2',
        'delivery_fee' => 'decimal:2',
        'tax' => 'decimal:2',
    ];

    protected static function booted(): void
    {
        static::saving(function ($sale) {
            // Ensure delivery_fee is never NULL
            if (is_null($sale->delivery_fee)) {
                $sale->delivery_fee = 0;
            }
        });
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function items()
    {
        return $this->hasMany(SaleItem::class);
    }

    /**
     * Recalculate subtotal and total_amount based on sale items
     */
    public function recalculateTotals(): void
    {
        // Calculate subtotal from all items
        $subtotal = $this->items()->sum('subtotal');
    
        // Use absolute discount, tax, and delivery_fee amounts
        $discountAmount = (float) ($this->discount ?? 0);
        $deliveryFee = (float) ($this->delivery_fee ?? 0);
        $tax = (float) ($this->tax ?? 0);
    
        // Calculate total amount
        $totalAmount = $subtotal - $discountAmount + $deliveryFee + $tax;
    
        // Ensure total amount is never negative
        $totalAmount = max(0, $totalAmount);
    
        // Update without triggering events to avoid infinite loops
        $this->withoutEvents(function () use ($subtotal, $discountAmount, $totalAmount) {
            $this->update([
                'subtotal' => round($subtotal, 2),
                'discount' => round($discountAmount, 2),
                'total_amount' => round($totalAmount, 2),
            ]);
        });
    }
    
}
