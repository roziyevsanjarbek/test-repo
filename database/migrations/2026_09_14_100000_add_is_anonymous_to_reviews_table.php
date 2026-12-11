<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reviews', function (Blueprint $table) {
            // Reviewer identity is always stored (reviewer_type/reviewer_id) for
            // audit/security — this flag only controls whether the public API
            // exposes it (ReviewResource hides it unless viewed as admin).
            $table->boolean('is_anonymous')->default(false)->after('comment');
        });
    }

    public function down(): void
    {
        Schema::table('reviews', function (Blueprint $table) {
            $table->dropColumn('is_anonymous');
        });
    }
};
