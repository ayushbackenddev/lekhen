<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Wallet extends Model
{
    use HasFactory, SoftDeletes;

    protected $guarded = [];

    public function user() {
        return $this->belongsTo(User::class);
    }

    public static function for(int $userId): self
    {
        return static::firstOrCreate(['user_id' => $userId], ['amount' => 0]);
    }

    public function credit(float $amount, array $meta = [], string $type = 'deposit'): void
    {
        $this->increment('amount', $amount);
        $this->increment('total_amount', $amount);
        $this->transactions()->create([
            'user_id' => $this->user_id,
            'type' => $type,
            'direction' => 'credit',
            'amount' => $amount,
            'meta' => $meta,
        ]);
    }

    public function debit(float $amount, array $meta = [], string $type = 'purchase'): void
    {
        if ($this->amount < $amount) abort(422, 'Insufficient wallet balance.');
        $this->decrement('total_amount', $amount);
        $this->transactions()->create([
            'user_id' => $this->user_id,
            'type' => $type,
            'direction' => 'debit',
            'amount' => $amount,
            'meta' => $meta,
        ]);
    }
}
