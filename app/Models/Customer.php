<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Customer extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'sender_phone', 'customer_phone', 'logistic','location','created_at'];

    public function sales()
    {
        return $this->hasMany(Sale::class);
    }
}
