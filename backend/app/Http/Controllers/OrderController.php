<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\Order;
use App\Services\MatchingEngine;
use App\Support\Dec;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    public function orderBook(Request $request)
    {
        $symbol = $request->query('symbol', 'BTC');

        $buys = Order::query()
            ->where('symbol', $symbol)
            ->where('side', 'buy')
            ->where('status', Order::OPEN)
            ->orderByDesc('price')
            ->orderBy('created_at')
            ->get();

        $sells = Order::query()
            ->where('symbol', $symbol)
            ->where('side', 'sell')
            ->where('status', Order::OPEN)
            ->orderBy('price')
            ->orderBy('created_at')
            ->get();

        return response()->json([
            'symbol' => $symbol,
            'buy' => $buys,
            'sell' => $sells,
        ]);
    }

    public function myOrders(Request $request)
    {
        $user = $request->user();

        $q = Order::query()->where('user_id', $user->id)->orderByDesc('created_at');

        if ($request->filled('symbol')) $q->where('symbol', $request->query('symbol'));
        if ($request->filled('side')) $q->where('side', $request->query('side'));
        if ($request->filled('status')) $q->where('status', (int)$request->query('status'));

        return response()->json($q->paginate(20));
    }

    public function store(Request $request, MatchingEngine $engine)
    {
        $data = $request->validate([
            'symbol' => 'required|in:BTC,ETH',
            'side' => 'required|in:buy,sell',
            'price' => 'required|numeric|min:0.00000001',
            'amount' => 'required|numeric|min:0.00000001',
        ]);

        return DB::transaction(function () use ($request, $data, $engine) {
            $user = $request->user();

            $u = \App\Models\User::whereKey($user->id)->lockForUpdate()->firstOrFail();

            $price = number_format((float)$data['price'], 8, '.', '');
            $amount = number_format((float)$data['amount'], 8, '.', '');

            $lockedUsd = '0';

            if ($data['side'] === 'buy') {
                $cost = Dec::mul($price, $amount); // amount*price
                if (Dec::cmp((string)$u->balance, $cost) < 0) {
                    throw ValidationException::withMessages(['balance' => 'Insufficient USD balance']);
                }
                $u->balance = Dec::sub((string)$u->balance, $cost);
                $u->save();

                $lockedUsd = $cost;
            }

            if ($data['side'] === 'sell') {
                $asset = Asset::where('user_id', $u->id)
                    ->where('symbol', $data['symbol'])
                    ->lockForUpdate()
                    ->first();

                if (!$asset || Dec::cmp((string)$asset->amount, $amount) < 0) {
                    throw ValidationException::withMessages(['asset' => 'Insufficient asset balance']);
                }

                $asset->amount = Dec::sub((string)$asset->amount, $amount);
                $asset->locked_amount = Dec::add((string)$asset->locked_amount, $amount);
                $asset->save();
            }

            $order = Order::create([
                'user_id' => $u->id,
                'symbol' => $data['symbol'],
                'side' => $data['side'],
                'price' => $price,
                'amount' => $amount,
                'locked_usd' => $lockedUsd,
                'status' => Order::OPEN,
            ]);

            $engine->tryMatch($order);

            return response()->json($order->fresh(), 201);
        });
    }

    public function cancel(Request $request, Order $order)
    {
        $user = $request->user();

        if ((int)$order->user_id !== (int)$user->id) {
            abort(403);
        }
        if ((int)$order->status !== Order::OPEN) {
            return response()->json(['message' => 'Order is not open'], 422);
        }

        return DB::transaction(function () use ($order) {
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ((int)$order->status !== Order::OPEN) {
                return response()->json(['message' => 'Order is not open'], 422);
            }

            $u = \App\Models\User::whereKey($order->user_id)->lockForUpdate()->firstOrFail();

            if ($order->side === 'buy') {
                $u->balance = Dec::add((string)$u->balance, (string)$order->locked_usd);
                $u->save();
            }

            if ($order->side === 'sell') {
                $asset = Asset::where('user_id', $order->user_id)
                    ->where('symbol', $order->symbol)
                    ->lockForUpdate()
                    ->firstOrFail();

                $asset->locked_amount = Dec::sub((string)$asset->locked_amount, (string)$order->amount);
                $asset->amount = Dec::add((string)$asset->amount, (string)$order->amount);
                $asset->save();
            }

            $order->status = Order::CANCELLED;
            $order->locked_usd = '0';
            $order->save();

            return response()->json(['message' => 'Cancelled', 'order' => $order]);
        });
    }
}
