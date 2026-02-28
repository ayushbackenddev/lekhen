<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SellerAchievement extends Model
{
    use HasFactory;
     protected $fillable = [
        'seller_id',
        'year',
        'quarter',
        'badge',
        'total_score'
    ];
}
