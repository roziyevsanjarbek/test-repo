<?php

namespace Database\Seeders;

use App\Domain\Carrier\Models\Carrier;
use App\Domain\Job\Models\Vacancy;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class CarrierVacancySeeder extends Seeder
{
    public function run(): void
    {
        Schema::disableForeignKeyConstraints();

        Vacancy::query()->truncate();
        Carrier::query()->truncate();

        Schema::enableForeignKeyConstraints();

        $totalCarriers = random_int(40, 50);

        $pendingCount  = random_int(6, 8);
        $rejectedCount = random_int(6, 8);

        $approvedCount = $totalCarriers - $pendingCount - $rejectedCount;

        if ($approvedCount < 1) {
            $approvedCount = 1;
            $pendingCount = 1;
            $rejectedCount = max(1, $totalCarriers - $approvedCount - $pendingCount);
        }

        $targetVacancies = random_int(200, 300);

        $approvedCarriers = collect();

        for ($i = 1; $i <= $approvedCount; $i++) {
            $approvedCarriers->push(
                Carrier::create($this->makeCarrierData(
                    status: 'approved',
                    index: $i
                ))
            );
        }

        for ($i = 1; $i <= $pendingCount; $i++) {
            Carrier::create($this->makeCarrierData(
                status: 'pending',
                index: $approvedCount + $i
            ));
        }

        for ($i = 1; $i <= $rejectedCount; $i++) {
            Carrier::create($this->makeCarrierData(
                status: 'rejected',
                index: $approvedCount + $pendingCount + $i
            ));
        }

        $remainingVacancies = $targetVacancies;

        foreach ($approvedCarriers as $index => $carrier) {
            $carriersLeft = $approvedCarriers->count() - $index;

            $minForThis = max(3, $remainingVacancies - ($carriersLeft - 1) * 10);
            $maxForThis = max($minForThis, min(10, $remainingVacancies - ($carriersLeft - 1) * 3));

            if ($carriersLeft === 1) {
                $vacancyCount = $remainingVacancies;
            } else {
                $vacancyCount = random_int($minForThis, $maxForThis);
            }

            for ($v = 1; $v <= $vacancyCount; $v++) {
                Vacancy::create($this->makeVacancyData($carrier, $v));
            }

            $remainingVacancies -= $vacancyCount;
        }
    }

    private function makeCarrierData(string $status, int $index): array
    {
        $fake = fake();
        $companyBase = $fake->company();

        return [
            'company_name'        => $companyBase . ' ' . $index,
            'tin'                 => (string) $fake->unique()->numerify('###########'),
            'state_incorporated'  => $fake->state(),
            'website'             => $fake->boolean(70) ? $fake->url() : null,
            'business_started_at' => $fake->dateTimeBetween('-15 years', '-6 months')->format('Y-m-d'),

            'email'               => "carrier{$index}@" . $fake->freeEmailDomain(),
            'username'            => Str::slug($companyBase) . '-' . $index,
            'password'            => Hash::make('password123'),

            'agreed_terms'        => true,
            'agreed_terms_at'     => now(),

            'status'              => $status,
            'verified_at'         => $status === 'approved' ? now() : null,
            'verified_by'         => $status === 'approved' ? 1 : null,
            'rejection_reason'    => $status === 'rejected'
                ? $fake->randomElement([
                    'Incomplete documents',
                    'Invalid business information',
                    'TIN verification failed',
                    'Company details do not match',
                ])
                : null,
        ];
    }

    private function makeVacancyData(Carrier $carrier, int $index): array
    {
        $fake = fake();

        $jobTitles = [
            'Truck Driver',
            'Dispatcher',
            'Logistics Coordinator',
            'Fleet Manager',
            'Route Planner',
            'Warehouse Operator',
            'Delivery Driver',
            'Operations Manager',
            'Logistics Specialist',
            'Transport Supervisor',
        ];

        $employmentTypes = [
            'full_time',
            'part_time',
            'contract',
            'temporary',
        ];

        $currencies = ['USD', 'UZS', 'EUR'];

        $title = $fake->randomElement($jobTitles);

        $isPublished = $fake->boolean(75);
        $isClosed = !$isPublished && $fake->boolean(40);

        $status = $isPublished
            ? Vacancy::STATUS_PUBLISHED
            : ($isClosed ? Vacancy::STATUS_CLOSED : Vacancy::STATUS_DRAFT);

        return [
            'carrier_id'      => $carrier->id,
            'title'           => $title . ' #' . $index . ' ' . $fake->city(),
            'description'     => $fake->paragraphs(3, true),
            'employment_type'  => $fake->randomElement($employmentTypes),

            'salary_from'     => $fake->numberBetween(300, 1500),
            'salary_to'       => $fake->numberBetween(1600, 5000),
            'salary_currency' => $fake->randomElement($currencies),

            'requirements'    => [
                $fake->sentence(),
                $fake->sentence(),
                $fake->sentence(),
            ],
            'responsibilities' => [
                $fake->sentence(),
                $fake->sentence(),
                $fake->sentence(),
            ],

            'status'       => $status,
            'published_at' => $status === Vacancy::STATUS_PUBLISHED
                ? $fake->dateTimeBetween('-3 months', 'now')
                : null,
            'expires_at'   => $fake->dateTimeBetween('now', '+6 months'),

        ];
    }
}