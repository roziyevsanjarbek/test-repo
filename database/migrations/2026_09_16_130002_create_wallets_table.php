<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Polymorphic owner (walletable_id/walletable_type) — Driver
     * or Carrier, same morph-map aliases already registered in
     * AppServiceProvider for those models (used elsewhere
     * for truck_listings.seller), no new map entries
     * needed. Exactly one wallet per owner (the unique constraint below).
     * `balance` is a denormalized running total, kept in sync with
     * wallet_transactions by the Actions that write to it (a later step) —
     * never written directly anywhere else.
     */
    public function up(): void
    {
        Schema::create('wallets', function (Blueprint $table) {
            $table->id();
            $table->morphs('walletable');

            $table->decimal('balance', 14, 2)->default(0);

            $table->timestamps();

            $table->unique(['walletable_id', 'walletable_type'], 'wallets_owner_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wallets');
    }
};
