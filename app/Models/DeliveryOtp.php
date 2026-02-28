<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DeliveryOtp extends Model
{
    use HasFactory;

    protected $fillable = ['order_id', 'otp', 'is_used', 'expires_at'];
}
