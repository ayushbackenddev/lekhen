<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AuctionWon extends Model
{
    use HasFactory;
    protected $guarded = [];

    // protected $fillable = [
    //     'seller_id',
    //     'product_id',
    //     'user_id',
    //     'bid_id',
    //     'priority',
    //     'status',
    //     'payment_expires_at',
    //     'payment_method'
    // ];

    public function bid()
    {
        return $this->belongsTo(Bid::class);
    }

    public function auctionWonProduct()
    {
        return $this->hasMany(AuctionWonProduct::class, 'order_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
