<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LostAndFound extends Model
{
    use HasFactory;

    protected $guarded = [];

    /**
     * Get the user who posted this lost and found item
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'from_user_id');
    }

    /**
     * Get the full image path URL
     */
    public function getImageAttribute($value)
    {
        if (empty($value)) {
            return null;
        }

        $path = 'storage/' . ltrim($value, '/');

        // Prefer configured app URL so we always return an absolute URL
        $appUrl = config('app.url');
        if (!empty($appUrl)) {
            return rtrim($appUrl, '/') . '/' . ltrim($path, '/');
        }

        // Fallback to URL generator which may use the current request
        return url($path);
    }
}
