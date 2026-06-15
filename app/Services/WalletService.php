<?php

namespace App\Services;

use App\Models\User;
use App\Models\Wallet;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Exception;


class WalletService 
{
    /**
     * Get a user's wallet or create one if it doesn't exist.
     */
    public function getOrCreateWallet(User $user, string $currency = 'NGN'): Wallet
    {
        if (!Auth::check() || Auth::id() !== $user->id) {
            throw new Exception('Unauthorized: Operation can only be performed for the authenticated user.');
        }
        $wallet = Wallet::firstOrCreate(
            ['user_id' => $user->id, 'currency' => strtoupper($currency)],
            ['balance' => 0.00, 'ledger_balance' => 0.00, 'is_active' => true]
        );

        $wallet->holder()->associate($user);
        $wallet->save();

        return $wallet;
    
    }
}