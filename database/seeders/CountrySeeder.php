<?php

namespace Database\Seeders;

use App\Models\Country;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;

class CountrySeeder extends Seeder
{
    public function run(): void
    {
        $countries = json_decode(
            File::get(database_path('data/countries/countries.json')),
            true
        );

        $data = [];

        foreach ($countries as $country) {

            $data[] = [
                'id' => $country['id'],
                'name' => $country['name'],
                'iso3' => $country['iso3'],
                'numeric_code' => $country['numeric_code'],
                'iso2' => $country['iso2'],
                'phonecode' => $country['phonecode'],
                'capital' => $country['capital'],
                'currency' => $country['currency'],
                'currency_name' => $country['currency_name'],
                'currency_symbol' => $country['currency_symbol'],
                'tld' => $country['tld'],
                'native' => $country['native'],
                'population' => $country['population'],
                'gdp' => $country['gdp'],
                'region' => $country['region'],
                'region_id' => $country['region_id'],
                'subregion' => $country['subregion'],
                'subregion_id' => $country['subregion_id'],
                'nationality' => $country['nationality'],
                'area_sq_km' => $country['area_sq_km'],
                'postal_code_format' => $country['postal_code_format'],
                'postal_code_regex' => $country['postal_code_regex'],
                'timezones' => json_encode($country['timezones']),
                'translations' => json_encode($country['translations']),
                'latitude' => $country['latitude'],
                'longitude' => $country['longitude'],
                'emoji' => $country['emoji'],
                'emojiU' => $country['emojiU'],
                'flag' => $country['flag'],
                'wikiDataId' => $country['wikiDataId'],
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        Country::insert($data);
    }
}
