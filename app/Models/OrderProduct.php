<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class OrderProduct extends Model
{
    use HasFactory;
    protected $guarded = [];

    public function order()
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function productImages()
    {
        return $this->hasMany(ProductImage::class, 'product_id', 'product_id');
    }

    public function productFields()
    {
        return $this->hasMany(ProductField::class, 'product_id', 'product_id');
    }

    public function getReviewByUser($userId)
    {
        return $this->hasOne(Review::class, 'product_id', 'product_id')
            ->where('user_id', $userId);
    }
}
