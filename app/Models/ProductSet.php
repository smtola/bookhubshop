<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProductSet extends Model
{
    use HasFactory;

    protected $fillable = [
        'set_product_id',
        'item_product_id',
        'quantity',
    ];

    /**
     * The product that is the set (bundle)
     */
    public function setProduct()
    {
        return $this->belongsTo(Product::class, 'set_product_id');
    }

    /**
     * The individual product that is part of the set
     */
    public function itemProduct()
    {
        return $this->belongsTo(Product::class, 'item_product_id');
    }
}
