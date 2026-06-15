<?php

namespace Modules\Transaction\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
// use Modules\Transaction\Database\Factories\TransactionFactory;

#[Fillable(['user_id',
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
    use HasFactory, SoftDeletes;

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
}
