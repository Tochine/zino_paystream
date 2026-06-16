<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['user_id', 'currency', 'holder_type', 'balance', 'ledger_balance', 'is_active'])]
class Wallet extends Model
{
    use HasUuids, SoftDeletes;
    protected function casts(): array
    {
        return [
            'balance'        => 'decimal:8',
            'ledger_balance' => 'decimal:8',
            'is_active'      => 'boolean',
        ];
    }

    public function holder()
    {
        return $this->morphTo('holder', 'holder_type', 'user_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
