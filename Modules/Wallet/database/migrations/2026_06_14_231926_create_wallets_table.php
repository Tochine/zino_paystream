<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('wallets', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            $table->string('currency')->default('NGN');
            $table->string('symbol')->nullable();
            $table->string('holder_type');
            $table->decimal('balance', 20, 8)->default(0);
            $table->decimal('ledger_balance', 20, 8)->default(0);
            $table->boolean('is_active')->default(true);
            $table->boolean('is_default')->default(false);
            $table->softDeletes();
            
            $table->unique(['user_id', 'currency', 'holder_type']);
            $table->index(['user_id', 'is_active']);
            $table->index(['currency']);
            
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('wallets');
    }
};
