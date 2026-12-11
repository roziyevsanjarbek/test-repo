<?php

namespace Database\Seeders;

use App\Models\State;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;

class StateSeeder extends Seeder
{
    public function run(): void
    {
        $files = File::files(database_path('data/states'));

        foreach ($files as $file) {

            $states = json_decode(File::get($file), true);

            if (!$states) {
                continue;
            }

            $insert = [];

            foreach ($states as $state) {

                $insert[] = [
                    'id' => $state['id'],
                    'name' => $state['name'],
                    'country_id' => $state['country_id'],
                    'country_code' => $state['country_code'],
                    'fips_code' => $state['fips_code'],
                    'iso2' => $state['iso2'],
                    'iso3166_2' => $state['iso3166_2'],
                    'type' => $state['type'],
                    'level' => $state['level'],
                    'parent_id' => $state['parent_id'],
                    'native' => $state['native'],
                    'latitude' => $state['latitude'],
                    'longitude' => $state['longitude'],
                    'timezone' => $state['timezone'],
                    'translations' => json_encode($state['translations']),
                    'population' => $state['population'],
                    'flag' => $state['flag'],
                    'wikiDataId' => $state['wikiDataId'],
                    'created_at' => $state['created_at'] ?? now(),
                    'updated_at' => $state['updated_at'] ?? now(),
                ];

                if (count($insert) >= 1000) {
                    State::insert($insert);
                    $insert = [];
                }
            }

            if (!empty($insert)) {
                State::insert($insert);
            }

            $this->command->info($file->getFilename().' imported');
        }
    }
}
