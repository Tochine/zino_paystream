<?php

namespace Modules\Transaction\Services;

use App\Models\User;
use Modules\Wallet\Models\Wallet;
use Modules\Transaction\Models\Transaction;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Modules\Wallet\Services\WalletService;
use Illuminate\Support\Facades\Redis;
use Exception;
use Modules\Transaction\Events\PaymentStatusChanged;


class TransactionService
{
    public function __construct(private WalletService $walletService) {}

    public function createTransaction(User $user, array $data): Transaction
    {
        $ref = Transaction::generateUniqueReference();

        $data['reference'] = $ref;

        if (empty($data['idempotency_key'])) {
            throw new Exception("indempotency key is missing", "no key", 400);
        }

        $existing = $this->findByIdempotencyKey($data['idempotency_key'], $user->id, $data['amount'], $data['currency']);
        if ($existing) {
            Log::info('Idempotent transaction replay', [
                'idempotency_key' => $data['idempotency_key'],
                'transaction_ref'  => $ref,
            ]);

            throw new Exception('Transaction in progress', 403);
        }

        Redis::set(
            "idempotency-key:{$data['idempotency_key']}:{$user->id}:{$data['amount']}:{$data['currency']}",
            $data['idempotency_key'], 
            "EX", 86400,
            "NX"
        );

        // Execute within a DB transaction for atomicity 
        $transaction = DB::transaction(function () use ($user, $data) {
            $wallet = $this->walletService->getOrCreateWallet($user, $data['currency'] ?? 'NGN');
 
            // Capture balance snapshot 
            $balanceBefore = $wallet->balance;
 
            // Apply balance change (uses lockForUpdate internally)
            $updatedWallet = $this->walletService->applyTransaction(
                $wallet,
                $data['type'],
                $data['amount']
            );
 
            $transaction = Transaction::create([
                'user_id'         => $user->id,
                'wallet_id'       => $updatedWallet->id,
                'reference'       => $data['reference'],
                'type'            => $data['type'],
                'status'          => 'completed',
                'amount'          => $data['amount'],
                'currency'        => $data['currency'] ?? 'NGN',
                'balance_before'  => $balanceBefore,
                'balance_after'   => $updatedWallet->balance,
                'description'     => $data['description'] ?? null,
                'metadata'        => $data['metadata'] ?? null,
                'channel'         => $data['channel'] ?? 'api',
                'processed_at'    => now(),
            ]);
 
            return $transaction;
        }, 3);

        Redis::del("idempotency-key:{$data['idempotency_key']}:{$user->id}:{$data['amount']}:{$data['currency']}");

        event(new PaymentStatusChanged(
            paymentId: $transaction->id,
            status: $transaction->status,
            timestamp: now()->toISOString(),
            userId: $transaction->user_id
        ));

        return $transaction->refresh();
    }

    function findByIdempotencyKey(string $key, string $id, string $amount, string $currency): bool
    {
        return Redis::exists("indempotency-key:{$key}:{$id}:{$amount}:{$amount}:{$currency}");
    }
}