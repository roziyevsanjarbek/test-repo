<?php

namespace Database\Seeders;

use App\Models\Region;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;

class RegionSeeder extends Seeder
{
    public function run(): void
    {
        $regions = json_decode(
            File::get(database_path('data/regions/regions.json')),
            true
        );

        $insert = [];

        foreach ($regions as $region) {

            $insert[] = [
                'id' => $region['id'],
                'name' => $region['name'],
                'translations' => json_encode($region['translations']),
                'flag' => $region['flag'],
                'wikiDataId' => $region['wikiDataId'],
                'created_at' => $region['created_at'],
                'updated_at' => $region['updated_at'],
            ];
        }

        Region::insert($insert);
    }
}
