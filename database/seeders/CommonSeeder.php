<?php

namespace Database\Seeders;

use Database\Seeders\Common\TransportTypeSeeder;
use Database\Seeders\Common\WorkFormatSeeder;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class CommonSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->call([
            TransportTypeSeeder::class,
            WorkFormatSeeder::class,
        ]);
    }
}
