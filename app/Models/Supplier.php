<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Supplier extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'contact_info',
        'email',
        'phone',
        'payment_terms',
        'credit_limit',
        'address',
    ];

    // Optional: relation to products
    public function products()
    {
        return $this->hasMany(Product::class);
    }
}
