<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Trade extends Model
{
    protected $fillable = [
        'buy_order_id','sell_order_id','symbol','price','amount','fee_usd','fee_asset'
    ];

    protected $casts = [
        'price' => 'decimal:8',
        'amount' => 'decimal:8',
        'fee_usd' => 'decimal:8',
        'fee_asset' => 'decimal:8',
    ];
}
