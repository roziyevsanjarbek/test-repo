<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Append-only ledger for a wallet's balance changes.
     *
     * `source` distinguishes HOW money entered/left the wallet — 'manual'
     * (an admin tops it up by hand, the only path that exists today) vs.
     * 'payme'/'click' (reserved for when those integrations exist — no
     * code uses these values yet, this column just means adding them
     * later needs no schema change).
     *
     * `reference` (nullable morph) optionally points at WHAT a
     * transaction was for — e.g. a `services` row once a driver can pay
     * for one out of their wallet (a later step); left unpopulated until
     * then.
     */
    public function up(): void
    {
        Schema::create('wallet_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wallet_id')->constrained()->cascadeOnDelete();

            $table->string('type'); // credit | debit
            $table->decimal('amount', 14, 2);
            $table->string('source')->default('manual'); // manual | payme | click
            $table->string('status')->default('completed'); // pending | completed | failed
            $table->text('reason')->nullable();

            $table->nullableMorphs('reference');

            $table->foreignId('created_by')->nullable()->constrained('admins')->nullOnDelete();

            $table->timestamps();

            $table->index(['wallet_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wallet_transactions');
    }
};
