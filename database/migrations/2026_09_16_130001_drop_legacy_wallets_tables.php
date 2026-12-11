<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The legacy `wallets`/`wallet_transactions` tables (2026_01_27_160235 /
     * 2026_01_27_161301) were never actually used — both empty, only ever
     * read/written by App\Models\Wallet / App\Models\WalletTransactions /
     * App\Http\Controllers\Driver\WalletController, all removed alongside
     * this migration. Dropped here (not by deleting the old migration
     * files, which stay as history) to make room for a new, polymorphic
     * wallets/wallet_transactions pair (driver/organization/carrier/client, since removed)
     * under the same table names — see the next migration.
     */
    public function up(): void
    {
        Schema::dropIfExists('wallet_transactions');
        Schema::dropIfExists('wallets');
    }

    public function down(): void
    {
        // Deliberately not recreated — the old shape (driver-only,
        // bigInteger balance) is gone for good; rolling back this
        // migration does not resurrect it.
    }
};
