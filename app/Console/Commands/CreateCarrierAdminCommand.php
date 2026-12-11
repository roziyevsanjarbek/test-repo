<?php

namespace App\Console\Commands;

use App\Domain\Carrier\Admin\CarrierAdmin;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Spatie\Permission\Models\Role;

/** The first IziCarrier admin (the rest are added in the admin panel). */
class CreateCarrierAdminCommand extends Command
{
    protected $signature = 'carrier-admin:create {email} {--name=} {--super : give the super_admin role}';

    protected $description = "Create an admin of IziCarrier's own admin panel";

    public function handle(): int
    {
        $email = strtolower(trim((string) $this->argument('email')));
        $name = (string) ($this->option('name') ?: $this->ask('Name'));
        $password = (string) $this->secret('Password (min 8)');

        $validator = Validator::make(compact('email', 'name', 'password'), [
            'email' => ['required', 'email', 'unique:carrier_admins,email'],
            'name' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'min:8'],
        ]);
        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $admin = CarrierAdmin::query()->create(compact('email', 'name', 'password'));
        if ($this->option('super')) {
            $admin->assignRole(Role::findOrCreate(CarrierAdmin::SUPER_ADMIN, CarrierAdmin::GUARD));
        }

        $this->info("Carrier admin #{$admin->id} {$admin->email} created".($this->option('super') ? ' (super_admin)' : '').'.');

        return self::SUCCESS;
    }
}
