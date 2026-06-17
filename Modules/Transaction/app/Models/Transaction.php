<?php

namespace Modules\Transaction\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\SoftDeletes;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Support\Str;
use RuntimeException;
// use Modules\Transaction\Database\Factories\TransactionFactory;

#[Fillable([
    'user_id',
    'wallet_id',
    'reference',
    'type',
    'status',
    'amount',
    'currency',
    'balance_before',
    'balance_after',
    'description',
    'metadata',
    'channel',
    'parent_transaction_id',
    'processed_at'  
])]
class Transaction extends Model
{
    use HasFactory, SoftDeletes, HasUuids, HasApiTokens;

    /**
     * The attributes that are mass assignable.
     */
    // protected $fillable = [];

    // protected static function newFactory(): TransactionFactory
    // {
    //     // return TransactionFactory::new();
    // }

    protected function casts(): array
    {
        return [
            'amount'         => 'decimal:8',
            'balance_before' => 'decimal:8',
            'balance_after'  => 'decimal:8',
            'metadata'       => 'array',
            'processed_at'   => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function wallet()
    {
        return $this->belongsTo(Wallet::class);
    }

    public static function generateUniqueReference(
        int $maxAttempts = 5
    ): string {
        $attempt = 0;
    
        do {
            $reference = static::generateReference();
            $attempt++;
    
            $exists = static::query()
                ->where('reference', $reference)
                ->exists();
    
            if (! $exists) {
                return $reference;
            }
        } while ($attempt < $maxAttempts);
    
        throw new RuntimeException(
            "Unable to generate a unique transaction reference after {$maxAttempts} attempts."
        );
    }
    
    public static function generateReference(): string
    {
        return sprintf(
            'TXN-%s-%s',
            now()->format('Ymd'),
            strtoupper(Str::random(10))
        );
    }

    /**
     * Ensure transaction reference is unique.
     *
     * @throws Exception
     */
    public static function ensureReferenceDoesNotExist(string $reference): void
    {
        if (static::where('reference', $reference)->exists()) {
            throw new Exception(
                "Transaction with reference '{$reference}' already exists."
            );
        }
    }
}
