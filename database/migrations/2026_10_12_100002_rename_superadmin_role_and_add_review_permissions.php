<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

/**
 * The admin guard's super role is `super_admin` — what Admin::hasPermissionTo()
 * and the panel check — but it was seeded as `superadmin`. Rename it (merging
 * into `super_admin` when both exist), and create the review permissions the
 * review-report routes ask for.
 */
return new class extends Migration
{
    private const REVIEW_PERMISSIONS = ['review.view', 'review.moderate'];

    public function up(): void
    {
        DB::transaction(function () {
            $old = $this->roleId('superadmin');
            $new = $this->roleId('super_admin');

            if ($old && ! $new) {
                DB::table('roles')->where('id', $old)->update(['name' => 'super_admin', 'updated_at' => now()]);
                $new = $old;
            } elseif ($old && $new) {
                $this->moveRows('model_has_roles', ['model_id', 'model_type'], $old, $new);
                $this->moveRows('role_has_permissions', ['permission_id'], $old, $new);
                DB::table('roles')->where('id', $old)->delete();
            }

            foreach (self::REVIEW_PERMISSIONS as $name) {
                DB::table('permissions')->insertOrIgnore([
                    'name' => $name,
                    'guard_name' => 'admin',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            if ($new) {
                $ids = DB::table('permissions')->where('guard_name', 'admin')
                    ->whereIn('name', self::REVIEW_PERMISSIONS)->pluck('id');
                DB::table('role_has_permissions')->insertOrIgnore(
                    $ids->map(fn ($id) => ['permission_id' => $id, 'role_id' => $new])->all()
                );
            }
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        DB::transaction(function () {
            if (($new = $this->roleId('super_admin')) && ! $this->roleId('superadmin')) {
                DB::table('roles')->where('id', $new)->update(['name' => 'superadmin', 'updated_at' => now()]);
            }

            DB::table('permissions')->where('guard_name', 'admin')
                ->whereIn('name', self::REVIEW_PERMISSIONS)->delete();
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    private function roleId(string $name): ?int
    {
        return DB::table('roles')->where(['name' => $name, 'guard_name' => 'admin'])->value('id');
    }

    /** Re-points $old's pivot rows at $new, skipping ones $new already has. */
    private function moveRows(string $table, array $keys, int $old, int $new): void
    {
        DB::table($table)->where('role_id', $old)->get()->each(function ($row) use ($table, $keys, $new) {
            $match = collect($keys)->mapWithKeys(fn ($k) => [$k => $row->{$k}])->all();
            DB::table($table)->insertOrIgnore($match + ['role_id' => $new]);
        });
        DB::table($table)->where('role_id', $old)->delete();
    }
};
