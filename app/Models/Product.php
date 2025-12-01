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
        'name', 'barcode', 'category_id', 'supplier_id', 'image_url',  'unit_price', 'cost_price', 
        'quantity_available', 'sale_type', 'items_per_set', 'discount','descriptions'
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
     * Products included in this set (when this is a set product)
     */
    public function setItems()
    {
        return $this->hasMany(ProductSet::class, 'set_product_id');
    }

    /**
     * Sets that include this product (when this is an individual product)
     */
    public function includedInSets()
    {
        return $this->hasMany(ProductSet::class, 'item_product_id');
    }

    /**
     * Check if this product is a set
     */
    public function isSet()
    {
        return $this->sale_type === 'set';
    }

    /**
     * Get all item products for this set
     */
    public function getItemProducts()
    {
        if (!$this->isSet()) {
            return collect();
        }

        return $this->setItems()
            ->with('itemProduct:id,name,unit_price,quantity_available')
            ->get()
            ->map(function ($item) {
                return [
                    'product' => $item->itemProduct,
                    'quantity_per_set' => $item->quantity,
                ];
            });
    }

    /**
     * Update quantity available based on stock movements
     */
    public function updateQuantityFromStockMovements(): void
    {
        if ($this->isSet()) {
            // For set products, calculate available sets based on item products
            $itemProducts = $this->getItemProducts();
            
            if ($itemProducts->isEmpty()) {
                // No linked products, use items_per_set
                $totalIn = $this->stockMovements()
                    ->where('type', 'in')
                    ->sum('quantity');
                    
                $totalOut = $this->stockMovements()
                    ->where('type', 'out')
                    ->sum('quantity');
                
                $itemsPerSet = (int) ($this->items_per_set ?? 1);
                $availableSets = floor(($totalIn - $totalOut) / $itemsPerSet);
                
                $this->update([
                    'quantity_available' => $availableSets
                ]);
            } else {
                // Calculate based on minimum available sets from item products
                $setsAvailable = [];
                foreach ($itemProducts as $itemProduct) {
                    if ($itemProduct['product']) {
                        $availableQty = (int) ($itemProduct['product']->quantity_available ?? 0);
                        $neededPerSet = (int) $itemProduct['quantity_per_set'];
                        if ($neededPerSet > 0) {
                            $setsAvailable[] = floor($availableQty / $neededPerSet);
                        }
                    }
                }
                $availableSets = !empty($setsAvailable) ? min($setsAvailable) : 0;
                
                $this->update([
                    'quantity_available' => $availableSets
                ]);
            }
        } else {
            // For individual products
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
}
