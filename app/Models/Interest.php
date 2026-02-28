<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Interest extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = ['name', 'image', 'status'];

    public function getImageAttribute($val)
    {
        return checkFileExist($val, 'no_user_image');
    }
}
