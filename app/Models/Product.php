<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use HasFactory, SoftDeletes;

        /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $guarded = [];

    protected $casts = [
        'buy_it_now_by' => 'string',
        'awarded_to'    => 'string',
    ];

    public function winningBid()
    {
        return $this->hasOne(Bid::class)
            ->where('is_won', 1);
    }

    public function buyNowOrder()
    {
        return $this->hasOne(OrderProduct::class)
            ->where('is_buy_it_now', 1);
    }
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function images()
    {
        return $this->hasMany(ProductImage::class);
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function subcategory()
    {
        return $this->belongsTo(SubCategory::class);
    }

    public function scopeNotOwnedBy($query, $userId)
    {
        return $query->whereNot('user_id', $userId);
    }

    public function reviews()
    {
        return $this->hasMany(Review::class);
    }

    public function wishlists()
    {
        return $this->hasMany(WishlistProduct::class);
    }

    // Variant products (child)
    public function variantProducts()
    {
        return $this->hasMany(Product::class, 'product_id', 'id')
            ->whereNull('deleted_at');
    }

    // Parent product (if this is a variant)
    public function parentProduct()
    {
        return $this->belongsTo(Product::class, 'product_id', 'id');
    }

    // Product fields (attributes like size, color, etc.)
    public function fields()
    {
        return $this->hasMany(ProductField::class, 'product_id', 'id');
    }

    // Similar Products (by category)
    public function similarProducts()
    {
        return $this->hasMany(Product::class, 'category_id', 'category_id');
    }

    public function orderProducts()
    {
        return $this->hasMany(OrderProduct::class, 'product_id');
    }

    public function bids()
    {
        return $this->hasMany(Bid::class);
    }

    public function cart()
    {
        return $this->belongsTo(Cart::class);
    }

    // public function scopeNotMine($query, $userId)
    // {
    //     return $query->where('user_id', '!=', $userId);
    // } // use notMine($request->user()->id) this in controller
}
