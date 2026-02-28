<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SocialAccount extends Model
{
    use HasFactory;

    protected $table = "social_accounts";

    protected $fillable = ['provider', 'provider_id','user_id', 'email'];

    public function user()
    {
        return $this->belongsTo(User::class)->where('type', 'user');
    }
}
