<?php

namespace Database\Seeders;

use App\Models\Subregion;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;

class SubregionSeeder extends Seeder
{
    public function run(): void
    {
        $subregions = json_decode(
            File::get(database_path('data/subregions/subregions.json')),
            true
        );

        $insert = [];

        foreach ($subregions as $subregion) {

            $insert[] = [
                'id' => $subregion['id'],
                'name' => $subregion['name'],
                'translations' => json_encode($subregion['translations']),
                'region_id' => $subregion['region_id'],
                'flag' => $subregion['flag'],
                'wikiDataId' => $subregion['wikiDataId'],
                'created_at' => $subregion['created_at'],
                'updated_at' => $subregion['updated_at'],
            ];
        }

        Subregion::insert($insert);
    }
}
