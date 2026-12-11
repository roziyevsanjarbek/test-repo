<?php

namespace App\Domain\Wallet\Models;

use App\Domain\Wallet\Enums\WalletTransactionSource;
use App\Domain\Wallet\Enums\WalletTransactionStatus;
use App\Domain\Wallet\Enums\WalletTransactionType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Append-only ledger row — a wallet's balance is only ever changed by
 * inserting one of these (never by editing an existing row).
 */
class WalletTransaction extends Model
{
    protected $fillable = [
        'wallet_id',
        'type',
        'amount',
        'source',
        'status',
        'reason',
        'reference_id',
        'reference_type',
        'created_by',
        'created_by_type',
    ];

    protected function casts(): array
    {
        return [
            'type' => WalletTransactionType::class,
            'amount' => 'decimal:2',
            'source' => WalletTransactionSource::class,
            'status' => WalletTransactionStatus::class,
        ];
    }

    public function wallet(): BelongsTo
    {
        return $this->belongsTo(Wallet::class);
    }

    /**
     * What this transaction was for — e.g., a `services` row once a driver
     * can pay for one out of their wallet. Nullable/unpopulated until that
     * step exists.
     */
    public function reference(): MorphTo
    {
        return $this->morphTo();
    }

    /** The admin who topped up or debited by hand: an IziDriver admin, or one of IziCarrier's own. */
    public function creator(): MorphTo
    {
        return $this->morphTo('creator', 'created_by_type', 'created_by');
    }

    /** NULL type = an IziDriver admin (rows from before IziCarrier had admins of its own). */
    protected function getCreatedByTypeAttribute(?string $value): ?string
    {
        return $value ?? ($this->attributes['created_by'] ?? null ? 'admin' : null);
    }

    /**
     * The type column for a new row: only IziCarrier's admins are written
     * down, so an IziDriver admin's row looks as it always did.
     *
     * @return array{created_by_type?: string}
     */
    public static function creatorType(?Model $admin): array
    {
        return $admin && $admin->getMorphClass() !== 'admin' ? ['created_by_type' => $admin->getMorphClass()] : [];
    }
}
