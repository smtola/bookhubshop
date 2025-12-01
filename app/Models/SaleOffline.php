<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class SaleOffline extends Model
{
    use HasFactory;

    protected $fillable = ['user_id', 'reference', 'subtotal', 'discount', 'tax', 'total_amount', 'sale_date','payment_method','remark','created_at'];

    protected $casts = [
        'sale_date' => 'date',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function items()
    {
        return $this->hasMany(SaleItem::class);
    }
}
