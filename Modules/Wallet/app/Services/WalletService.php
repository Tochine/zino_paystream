<?php

namespace Modules\Wallet\Services;

use App\Models\User;
use Modules\Wallet\Models\Wallet;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Modules\Wallet\Helpers\MoneyMath;
use Exception;


class WalletService 
{
    /**
     * Get a user's wallet or create one if it doesn't exist.
     */
    public function getOrCreateWallet(User $user, string $currency = 'NGN'): Wallet
    {
        // if (!Auth::check() || Auth::id() !== $user->id) {
        //     throw new Exception('Unauthorized: Operation can only be performed for the authenticated user.');
        // }
 
        // Determine if this will be the first wallet for the user
        $wallet = DB::transaction(function() use ($user, $currency) {
            $isFirstWallet = Wallet::where('user_id', $user->id)->exists();

            return Wallet::firstOrCreate(
                ['user_id' => $user->id, 'currency' => strtoupper($currency)],
                ['balance' => 0.00, 'ledger_balance' => 0.00, 'is_active' => true, 'is_default' => $isFirstWallet, 'holder_type' => $user->getMorphClass()]
            );
        });

        return $wallet;
    
    }

    public function applyTransaction(Wallet $wallet, string $type, string $amount): Wallet
    {
        return DB::transaction(function () use ($wallet, $type, $amount) {
            // Acquire a row-level exclusive lock before reading the balance.
            // Any concurrent transaction attempting to lock this row will block
            // until this transaction commits or rolls back.
            $locked = Wallet::where('id', $wallet->id)
                ->where('is_active', true)
                ->lockForUpdate()
                ->first();
 
            if (! $locked) {
                throw new ErrorHandler("Your {$wallet->currency} wallet not found or inactive.", "not found", 404);
            }

            $balance = MoneyMath::of($locked->balance);
            $delta   = MoneyMath::of($amount);
 
            if ($type === 'debit') {
                if ($balance->isLessThan($delta)) {
                    throw new ErrorHandler(
                        "Insufficient balance. Available: {$balance->toDecimal()}, Required: {$delta->toDecimal()}", "insufficient-fund", 402
                    );
                }
                $newBalance       = $balance->subtract($delta);
                $newLedgerBalance = MoneyMath::of($locked->ledger_balance)->subtract($delta);
            } else {
                $newBalance       = $balance->add($delta);
                $newLedgerBalance = MoneyMath::of($locked->ledger_balance)->add($delta);
            }
 
            $locked->balance        = $newBalance->toDecimal();
            $locked->ledger_balance = $newLedgerBalance->toDecimal();
            $locked->save();
 
            return $locked;
        });
    }

    public function getBalance($userId, string $currency = 'NGN'): float
    {
        return (float) Wallet::where('user_id', $userId)
            ->where('currency', strtoupper($currency))
            ->value('balance') ?? 0;
    }

    /**
     * Get the current balance of a wallet.
     *
     * @param Wallet $wallet The wallet to retrieve the balance from.
     * @return string The current balance as a decimal string.
     */
    // public function getBalance(Wallet $wallet): string
    // {
    //     // Refresh the wallet model to ensure we have the latest balance from the database.
    //     $wallet->refresh();
    //     return MoneyMath::of($wallet->balance)->toDecimal();
    // }

}