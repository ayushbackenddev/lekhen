<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Device extends Model
{
    protected $guarded = [];

    public static function get_user_tokens($user_id = 0)
    {
        return Device::where('user_id', $user_id)->get();
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
