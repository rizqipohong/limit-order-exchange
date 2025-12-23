<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    const OPEN = 1;
    const FILLED = 2;
    const CANCELLED = 3;

    protected $fillable = [
        'user_id','symbol','side','price','amount','locked_usd','status'
    ];

    protected $casts = [
        'price' => 'decimal:8',
        'amount' => 'decimal:8',
        'locked_usd' => 'decimal:8',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
