<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Project split, phase 3: IziCarrier's tables stop pointing at IziDriver's
 * tables (drivers, driver_files, admins) with foreign keys, so the two can
 * later live in separate databases. The columns and their indexes stay; only
 * the constraints go. Drivers are soft-deleted, so the dropped cascades never
 * fired anyway.
 *
 * carrier_access_logs also gets admin_name: the admin who changed a carrier's
 * pages is kept as id + name, as it may be an IziDriver admin or one of
 * IziCarrier's own admins (standalone mode).
 *
 * Every step is guarded, so the migration can run on any copy of the database.
 */
return new class extends Migration
{
    /** table => [column => [referenced table, on delete]] — on delete is only for down() */
    private const FOREIGN_KEYS = [
        'employees' => ['driver_id' => ['drivers', 'set null']],
        'vehicle_rentals' => ['driver_id' => ['drivers', 'cascade']],
        'vacancy_applications' => ['driver_id' => ['drivers', 'cascade']],
        'vacancy_application_documents' => ['driver_file_id' => ['driver_files', 'set null']],
        'cargo_trip_applications' => ['driver_id' => ['drivers', 'restrict']],
        'cargo_assignments' => ['driver_id' => ['drivers', 'set null']],
        'cargo_status_logs' => ['driver_id' => ['drivers', 'cascade']],
        'carriers' => ['verified_by' => ['admins', 'set null']],
        'carrier_access_logs' => ['admin_id' => ['admins', 'set null']],
    ];

    public function up(): void
    {
        foreach (self::FOREIGN_KEYS as $table => $columns) {
            foreach (array_keys($columns) as $column) {
                $name = $this->foreignKeyName($table, $column);
                if ($name !== null) {
                    Schema::table($table, fn (Blueprint $t) => $t->dropForeign($name));
                }
            }
        }

        if (Schema::hasTable('carrier_access_logs') && ! Schema::hasColumn('carrier_access_logs', 'admin_name')) {
            Schema::table('carrier_access_logs', function (Blueprint $table) {
                $table->string('admin_name')->nullable()->after('admin_id');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('carrier_access_logs', 'admin_name')) {
            Schema::table('carrier_access_logs', fn (Blueprint $t) => $t->dropColumn('admin_name'));
        }

        // The constraints come back only where no orphan rows block them.
        foreach (self::FOREIGN_KEYS as $table => $columns) {
            foreach ($columns as $column => [$references, $onDelete]) {
                if (Schema::hasColumn($table, $column) && $this->foreignKeyName($table, $column) === null) {
                    Schema::table($table, fn (Blueprint $t) => $t->foreign($column)->references('id')->on($references)->onDelete($onDelete));
                }
            }
        }
    }

    private function foreignKeyName(string $table, string $column): ?string
    {
        if (! Schema::hasTable($table)) {
            return null;
        }

        foreach (Schema::getForeignKeys($table) as $foreignKey) {
            if ($foreignKey['columns'] === [$column]) {
                return $foreignKey['name'];
            }
        }

        return null;
    }
};
