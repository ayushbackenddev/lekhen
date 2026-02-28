<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Banner extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = ['url', 'banner_image', 'status'];

    public function getBannerImageAttribute($val)
    {
        return checkFileExist($val, 'no_user_image');
    }
}
