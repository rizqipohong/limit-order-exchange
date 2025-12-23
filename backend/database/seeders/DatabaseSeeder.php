<?php

namespace Database\Seeders;

use App\Models\Asset;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $alice = User::firstOrCreate(
            ['email' => 'alice@test.com'],
            ['name' => 'Alice', 'password' => Hash::make('password'), 'balance' => '200000.00000000']
        );

        $bob = User::firstOrCreate(
            ['email' => 'bob@test.com'],
            ['name' => 'Bob', 'password' => Hash::make('password'), 'balance' => '1000.00000000']
        );

        Asset::updateOrCreate(
            ['user_id' => $alice->id, 'symbol' => 'BTC'],
            ['amount' => '1.00000000', 'locked_amount' => '0.00000000']
        );

        Asset::updateOrCreate(
            ['user_id' => $bob->id, 'symbol' => 'BTC'],
            ['amount' => '0.50000000', 'locked_amount' => '0.00000000']
        );
    }
}
