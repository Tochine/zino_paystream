<?php

use Illuminate\Support\Facades\Route;
use Modules\Transaction\Http\Controllers\Api\TransactionController;

Route::prefix('v1')->group(function() {

    Route::middleware(['auth:sanctum'])->group(function() {
        // Transactions
        Route::post('/transactions', [TransactionController::class, 'store']);
    });
});
