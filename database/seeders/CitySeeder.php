<?php

namespace Database\Seeders;

use App\Models\City;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;

class CitySeeder extends Seeder
{
    public function run(): void
    {
        $files = File::files(database_path('data/cities'));

        foreach ($files as $file) {

            $cities = json_decode(File::get($file), true);

            $data = [];

            foreach ($cities as $city) {

                $data[] = [
                    'id' => $city['id'],
                    'name' => $city['name'],
                    'state_id' => $city['state_id'],
                    'state_code' => $city['state_code'],
                    'country_id' => $city['country_id'],
                    'country_code' => $city['country_code'],
                    'type' => $city['type'],
                    'level' => $city['level'],
                    'parent_id' => $city['parent_id'],
                    'latitude' => $city['latitude'],
                    'longitude' => $city['longitude'],
                    'native' => $city['native'],
                    'population' => $city['population'],
                    'timezone' => $city['timezone'],
                    'translations' => json_encode($city['translations']),
                    'flag' => $city['flag'],
                    'wikiDataId' => $city['wikiDataId'],
                    'created_at' => $city['created_at'] ?? now(),
                    'updated_at' => $city['updated_at'] ?? now(),
                ];

                // Har 1000 ta yozuvda insert qiladi
                if (count($data) == 1000) {
                    City::insert($data);
                    $data = [];
                }
            }

            if (!empty($data)) {
                City::insert($data);
            }

            $this->command->info($file->getFilename() . ' imported');
        }
    }
}
