<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * IziCarrier's copy of IziDriver's admins as its chats show them (id, name):
 * AdminProfile reads it when internal.admin_profiles = copy. The monolith
 * keeps reading `admins`; the table stays empty there. Filled by
 * tools/split/database.php and the admin gateway's X-Admin-Name.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('admin_profiles')) {
            return;
        }

        Schema::create('admin_profiles', function (Blueprint $table) {
            $table->unsignedBigInteger('id')->primary(); // IziDriver's admins.id
            $table->string('name')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_profiles');
    }
};
