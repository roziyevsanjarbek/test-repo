<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Project split, phase 7a: IziCarrier's own admins (project-split-plan.md §11),
 * signed in with the `carrier_admin` guard. They are not IziDriver's admins:
 * those reach IziCarrier through the admin gateway. Roles are Spatie roles of
 * the `carrier_admin` guard; `super_admin` may do everything.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('carrier_admins')) {
            return;
        }

        Schema::create('carrier_admins', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->boolean('is_active')->default(true); // a blocked admin cannot sign in
            $table->timestamp('last_login_at')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('carrier_admins');
    }
};
