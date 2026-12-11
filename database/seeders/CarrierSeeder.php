<?php

namespace Database\Seeders;

use App\Domain\Carrier\Models\Carrier;
use App\Domain\Job\Models\Vacancy;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class CarrierSeeder extends Seeder
{
    public function run(): void
    {
        $carrier = Carrier::create([
            'company_name' => 'EGS Group LLC',
            'state_incorporated' => 'Toshkent',
            'website' => 'https://egs-group.test',
            'business_started_at' => '2014-01-01',
            'email' => 'info@egs.test',
            'username' => 'egsgroup',
            'password' => Hash::make('Password123!'),
            'agreed_terms' => true,
            'agreed_terms_at' => now(),
            'status' => 'approved',
            'verified_at' => now(),
        ]);

        $tashkent = $carrier->locations()->create([
            'name' => 'Toshkent Bosh Ofisi',
            'address_line1' => 'Mustaqillik ko‘chasi 100-uy',
            'city' => 'Toshkent',
            'region' => 'Toshkent shahri',
            'phone' => '+998 71 200 00 00',
            'is_primary' => true,
        ]);

        $tashkent->contacts()->create([
            'first_name' => 'Javlon',
            'last_name' => 'Karimov',
            'title' => 'Operations Manager',
            'phone' => '+998 71 200 00 01',
            'email' => 'javlon.karimov@egs.test',
            'is_primary' => true,
        ]);

        $samarkand = $carrier->locations()->create([
            'name' => 'Samarqand Filiali',
            'address_line1' => 'Registon ko‘chasi 25-uy',
            'city' => 'Samarqand',
            'region' => 'Samarqand viloyati',
            'phone' => '+998 66 200 00 00',
            'is_primary' => false,
        ]);

        $samarkand->contacts()->create([
            'first_name' => 'Dilshod',
            'last_name' => 'Islomov',
            'title' => 'Branch Manager',
            'phone' => '+998 66 200 00 01',
            'email' => 'dilshod.islomov@egs.test',
            'is_primary' => true,
        ]);
        $jobTitles = [
            'Truck Driver',
            'Dispatcher',
            'Fleet Manager',
            'Logistics Coordinator',
            'Safety Manager',
            'Operations Manager',
            'Route Planner',
            'CDL Driver',
            'Owner Operator',
            'Warehouse Supervisor',
        ];

        for ($i = 1; $i <= 200; $i++) {
            Vacancy::create([
                'carrier_id' => $carrier->id,

                'title' => fake()->randomElement($jobTitles) . ' #' . $i,

                'description' => fake()->paragraphs(3, true),

                'employment_type' => fake()->randomElement([
                    'full_time',
                    'part_time',
                    'contract',
                ]),

                'salary_from' => fake()->numberBetween(1000, 3000),
                'salary_to' => fake()->numberBetween(3000, 8000),
                'salary_currency' => 'USD',

                'requirements' => [
                    fake()->sentence(),
                    fake()->sentence(),
                    fake()->sentence(),
                ],

                'responsibilities' => [
                    fake()->sentence(),
                    fake()->sentence(),
                    fake()->sentence(),
                ],

                'status' => fake()->randomElement([
                    Vacancy::STATUS_PUBLISHED,
                    Vacancy::STATUS_PUBLISHED,
                    Vacancy::STATUS_PUBLISHED,
                    Vacancy::STATUS_DRAFT,
                    Vacancy::STATUS_CLOSED,
                ]),

                'published_at' => now()->subDays(rand(1, 180)),
                'expires_at' => now()->addDays(rand(30, 180)),

            ]);
        }
    }
}
