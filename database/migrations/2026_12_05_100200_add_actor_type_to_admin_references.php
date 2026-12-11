<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Project split, phase 7a: a review complaint can be resolved, and a wallet
 * topped up or debited, by one of IziCarrier's own admins as well as by an
 * IziDriver admin. The admin column stops being a foreign key to `admins` and
 * gets a type next to it: NULL = an IziDriver admin (every existing row),
 * 'carrier_admin' = one of IziCarrier's admins.
 *
 * Every step is guarded, so the migration can run on any copy of the database.
 */
return new class extends Migration
{
    /** table => [admin column, type column] */
    private const COLUMNS = [
        'review_reports' => ['resolved_by', 'resolved_by_type'],
        'wallet_transactions' => ['created_by', 'created_by_type'],
    ];

    public function up(): void
    {
        foreach (self::COLUMNS as $table => [$column, $type]) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            if ($name = $this->foreignKeyName($table, $column)) {
                Schema::table($table, fn (Blueprint $t) => $t->dropForeign($name));
            }

            if (! Schema::hasColumn($table, $type)) {
                Schema::table($table, fn (Blueprint $t) => $t->string($type, 32)->nullable()->after($column));
            }
        }
    }

    public function down(): void
    {
        foreach (self::COLUMNS as $table => [$column, $type]) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            if (Schema::hasColumn($table, $type)) {
                Schema::table($table, fn (Blueprint $t) => $t->dropColumn($type));
            }
            // The foreign key is not put back: rows by IziCarrier admins would block it.
        }
    }

    private function foreignKeyName(string $table, string $column): ?string
    {
        foreach (Schema::getForeignKeys($table) as $foreignKey) {
            if ($foreignKey['columns'] === [$column]) {
                return $foreignKey['name'];
            }
        }

        return null;
    }
};
