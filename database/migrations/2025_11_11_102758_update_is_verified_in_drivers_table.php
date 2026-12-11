<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('drivers', function (Blueprint $table) {
             $table->enum('is_verified', ['pending', 'inprogress', 'completed', 'rejected'])
                ->default('pending')
                ->change();
        });
        DB::table('drivers')->update([
            'is_verified' => DB::raw("CASE
                WHEN is_verified = '1' THEN 'completed'
                WHEN is_verified = '0' THEN 'pending'
                ELSE 'pending'
            END")
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('drivers', function (Blueprint $table) {
             $table->boolean('is_verified')->default(false)->change();
        });

        // ENUM qiymatlarini yana boolean ko‘rinishga o‘tkazamiz
        DB::table('drivers')->update([
            'is_verified' => DB::raw("CASE
                WHEN is_verified = 'completed' THEN 1
                ELSE 0
            END")
        ]);
    }
};
