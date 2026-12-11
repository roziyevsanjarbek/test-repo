<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * `payable` is polymorphic and carries one of two shapes, decided by
     * `payable_type` alone (no separate "purpose" column needed):
     * - Service payment: payable = App\Domain\Service\Models\Service
     * - Wallet top-up:   payable = the wallet owner itself (Driver/Carrier)
     *
     * This row's own `id` doubles as `merchant_trans_id` (sent when the
     * checkout link is generated, before Click ever contacts us) AND
     * `merchant_prepare_id`/`merchant_confirm_id` (sent back to Click on
     * Prepare/Complete) — one id, no separate token generator needed.
     */
    public function up(): void
    {
        Schema::create('click_transactions', function (Blueprint $table) {
            $table->id();

            $table->nullableMorphs('payable');

            $table->decimal('amount', 14, 2);

            $table->unsignedBigInteger('click_trans_id')->nullable()->unique();
            $table->unsignedBigInteger('click_paydoc_id')->nullable();

            // pending (checkout link generated, Click hasn't contacted us
            // yet) -> prepared (Prepare received) -> completed (Complete
            // received, business action ran) -> cancelled.
            $table->string('state')->default('pending');

            $table->integer('last_action')->nullable(); // 0 = Prepare, 1 = Complete
            $table->integer('error')->nullable();       // last error code WE returned
            $table->string('error_note')->nullable();
            $table->string('sign_time')->nullable();    // last sign_time Click sent, as-is

            $table->timestamp('prepared_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();

            $table->timestamps();

            $table->index('state');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('click_transactions');
    }
};
