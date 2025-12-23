<?php

namespace App\Services;

use App\Events\OrderMatched;
use App\Models\Asset;
use App\Models\Order;
use App\Models\Trade;
use App\Models\User;
use App\Support\Dec;
use Illuminate\Support\Facades\DB;

class MatchingEngine
{
    private const FEE_RATE = '0.015';

    public function tryMatch(Order $taker): void
    {
        DB::transaction(function () use ($taker) {
            $taker = Order::whereKey($taker->id)->lockForUpdate()->firstOrFail();
            if ((int)$taker->status !== Order::OPEN) return;

            $counterSide = $taker->side === 'buy' ? 'sell' : 'buy';

            $counter = Order::query()
                ->where('symbol', $taker->symbol)
                ->where('side', $counterSide)
                ->where('status', Order::OPEN)
                ->when($taker->side === 'buy',
                    fn($q) => $q->where('price', '<=', $taker->price),
                    fn($q) => $q->where('price', '>=', $taker->price),
                )
                ->orderBy('created_at')
                ->lockForUpdate()
                ->first();

            if (!$counter) return;
            if (Dec::cmp((string)$counter->amount, (string)$taker->amount) !== 0) {
                return;
            }

            $buyOrder  = $taker->side === 'buy' ? $taker : $counter;
            $sellOrder = $taker->side === 'sell' ? $taker : $counter;

            $tradePrice = (string)$counter->price;
            $amount     = (string)$taker->amount;

            $volumeUsd = Dec::mul($tradePrice, $amount);

            $feeUsd = Dec::mul($volumeUsd, self::FEE_RATE);

            $feeAsset = Dec::mul($amount, self::FEE_RATE);
            $assetToBuyer = Dec::sub($amount, $feeAsset);

            $buyerId  = (int)$buyOrder->user_id;
            $sellerId = (int)$sellOrder->user_id;
            $ids = [$buyerId, $sellerId];
            sort($ids);

            $u1 = User::whereKey($ids[0])->lockForUpdate()->firstOrFail();
            $u2 = User::whereKey($ids[1])->lockForUpdate()->firstOrFail();
            $buyer  = $buyerId === $u1->id ? $u1 : $u2;
            $seller = $sellerId === $u1->id ? $u1 : $u2;

            $buyerLocked = (string)$buyOrder->locked_usd;
            if (Dec::cmp($buyerLocked, $volumeUsd) < 0) {
                return;
            }

            $refund = Dec::sub($buyerLocked, $volumeUsd);

            $seller->balance = Dec::add((string)$seller->balance, $volumeUsd);

            $buyer->balance = Dec::add((string)$buyer->balance, $refund);

            $buyer->save();
            $seller->save();

            $buyerAsset = Asset::where('user_id', $buyer->id)
                ->where('symbol', $taker->symbol)
                ->lockForUpdate()
                ->first();

            if (!$buyerAsset) {
                $buyerAsset = Asset::create([
                    'user_id' => $buyer->id,
                    'symbol' => $taker->symbol,
                    'amount' => '0',
                    'locked_amount' => '0',
                ]);
                $buyerAsset->refresh();
                $buyerAsset = Asset::whereKey($buyerAsset->id)->lockForUpdate()->firstOrFail();
            }

            $buyerAsset->amount = Dec::add((string)$buyerAsset->amount, $assetToBuyer);
            $buyerAsset->save();

            $sellerAsset = Asset::where('user_id', $seller->id)
                ->where('symbol', $taker->symbol)
                ->lockForUpdate()
                ->firstOrFail();

            $sellerAsset->locked_amount = Dec::sub((string)$sellerAsset->locked_amount, $amount);
            $sellerAsset->save();

            $buyOrder->status = Order::FILLED;
            $sellOrder->status = Order::FILLED;
            $buyOrder->locked_usd = '0';
            $sellOrder->locked_usd = '0';
            $buyOrder->save();
            $sellOrder->save();

            $trade = Trade::create([
                'buy_order_id' => $buyOrder->id,
                'sell_order_id' => $sellOrder->id,
                'symbol' => $taker->symbol,
                'price' => $tradePrice,
                'amount' => $amount,
                'fee_usd' => $feeUsd,
                'fee_asset' => $feeAsset,
            ]);

            broadcast(new OrderMatched($trade, $buyer->id, $seller->id));
        });
    }
}
