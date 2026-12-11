<?php

namespace Database\Seeders\Common;

use App\Domain\Job\Models\WorkFormat;
use Illuminate\Database\Seeder;

class WorkFormatSeeder extends Seeder
{
    public function run(): void
    {
        $formats = [
            [
                'name_key' => 'company_driver',
                'sort_order' => 1,
                'is_active' => true,
                'meta' => null,
            ],
            [
                'name_key' => 'owner_operator',
                'sort_order' => 2,
                'is_active' => true,
                'meta' => null,
            ],
            [
                'name_key' => 'dispatcher',
                'sort_order' => 3,
                'is_active' => true,
                'meta' => null,
            ],
            [
                'name_key' => 'logistics_operator',
                'sort_order' => 4,
                'is_active' => true,
                'meta' => null,
            ],
            [
                'name_key' => 'freelance_driver',
                'sort_order' => 5,
                'is_active' => true,
                'meta' => null,
            ],
            [
                'name_key' => 'one_time_job',
                'sort_order' => 6,
                'is_active' => true,
                'meta' => null,
            ],
            [
                'name_key' => 'part_time',
                'sort_order' => 7,
                'is_active' => true,
                'meta' => null,
            ],
            [
                'name_key' => 'full_time',
                'sort_order' => 8,
                'is_active' => true,
                'meta' => null,
            ],
            [
                'name_key' => 'contract',
                'sort_order' => 9,
                'is_active' => true,
                'meta' => null,
            ],
            [
                'name_key' => 'temporary',
                'sort_order' => 10,
                'is_active' => true,
                'meta' => null,
            ],
            [
                'name_key' => 'shift_work',
                'sort_order' => 11,
                'is_active' => true,
                'meta' => null,
            ],
        ];

        foreach ($formats as $format) {
            WorkFormat::updateOrCreate(
                [
                    'name_key' => $format['name_key'],
                ],
                [
                    'sort_order' => $format['sort_order'],
                    'is_active' => $format['is_active'],
                    'meta' => $format['meta'],
                ]
            );
        }
    }
}
