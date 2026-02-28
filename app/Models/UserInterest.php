<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UserInterest extends Model
{
    use HasFactory;
    protected $guarded = [];

    public function interest()
    {
        return $this->hasOne(Interest::class, 'id', 'interest_id');
    }
}
