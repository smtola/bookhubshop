<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SaleItem extends Model
{
    use HasFactory;

    protected $fillable = ['sale_id', 'product_id', 'sale_offline_id', 'invoice_id', 'quantity', 'selling_price', 'subtotal'];

    protected static function booted(): void
    {
        // Auto-calculate subtotal before saving
        static::saving(function ($saleItem) {
            if ($saleItem->quantity && $saleItem->selling_price) {
                $saleItem->subtotal = $saleItem->quantity * $saleItem->selling_price;
            }
        });

        // Update parent Sale totals after saving
        static::saved(function ($saleItem) {
            // Reload the sale relationship to ensure we have the latest data
            $sale = Sale::find($saleItem->sale_id);
            if ($sale) {
                $sale->recalculateTotals();
            }
        });

        // Update parent Sale totals after deleting
        static::deleted(function ($saleItem) {
            // Get sale_id before the model is fully deleted
            $saleId = $saleItem->sale_id;
            $sale = Sale::find($saleId);
            if ($sale) {
                $sale->recalculateTotals();
            }
        });
    }

    public function sale()
    {
        return $this->belongsTo(Sale::class);
    }

    public function sale_offline()
    {
        return $this->belongsTo(SaleOffline::class);
    }

    public function invoice()
    {
        return $this->belongsTo(Invoice::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
