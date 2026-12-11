<?php

namespace Database\Seeders\Common;

use App\Domain\Job\Models\TransportType;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;

class TransportTypeSeeder extends Seeder
{
    public function run(): void
    {
        $transportTypes = json_decode(
            File::get(database_path('data/transport_types.json')),
            true
        );

        foreach ($transportTypes as $item) {
            TransportType::updateOrCreate(
                ['slug' => $item['slug']],
                [
                    'name' => $item['name'],
                    'name_ru' => $item['nameRu'],
                    'is_active' => filter_var($item['isActive'], FILTER_VALIDATE_BOOLEAN),
                    'sort_order' => $item['sortOrder'],

                    'tonnage' => $item['tonnage'],
                    'volume' => $item['volume'],

                    'length' => $item['length'],
                    'width' => $item['width'],
                    'height' => $item['height'],

                    'image_url' => str_replace(
                        'https://storage.diip.uz',
                        config('app.url'),
                        $item['imageUrl']
                    ),

                    // 'translations' => json_encode($item['translations']),
                    'translations' => $item['translations'],
                ]
            );
        }
    }
}
