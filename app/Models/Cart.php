<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Cart extends Model
{
    use HasFactory;
    protected $guarded = [];

    public function cartProduct()
    {
        return $this->hasMany(CartProduct::class, 'cart_id');
    }

    protected static function boot()
    {
        parent::boot();

        static::deleting(function ($cart) {
            $cart->cartProduct()->delete();
        });
    }
}
