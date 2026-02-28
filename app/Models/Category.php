<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Category extends Model
{
    use HasFactory, SoftDeletes;

    // App\Models\Category.php
    protected $fillable = [
        'category_name',
        'category_image',
        'status',
        'position'
    ];

    public function getCategoryImageAttribute($val)
    {
        return checkFileExist($val, 'no_user_image');
    }
}
