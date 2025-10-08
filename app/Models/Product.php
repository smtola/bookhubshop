<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Notifications\Notifiable;

class Product extends Model
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name', 'category_id', 'supplier_id', 'image_url',  'unit_price', 'cost_price', 
        'quantity_available'
    ];

    /**
     * Return raw stored path; Filament will generate the correct URL
     */
    public function getImageUrlAttribute($value)
    {
        return $value ?: null;
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function variants()
    {
        return $this->hasMany(ProductVariant::class);
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }
    
    public function purchaseItems()
    {
        return $this->hasMany(PurchaseItem::class);
    }

    public function saleItems()
    {
        return $this->hasMany(SaleItem::class);
    }

    public function stockMovements()
    {
        return $this->hasMany(StockMovement::class);
    }

    /**
     * Update quantity available based on stock movements
     */
    public function updateQuantityFromStockMovements(): void
    {
        $totalIn = $this->stockMovements()
            ->where('type', 'in')
            ->sum('quantity');
            
        $totalOut = $this->stockMovements()
            ->where('type', 'out')
            ->sum('quantity');
            
        $this->update([
            'quantity_available' => $totalIn - $totalOut
        ]);
    }
}
