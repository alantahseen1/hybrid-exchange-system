<?php

namespace Database\Seeders;

use App\Enums\ClientStatus;
use App\Enums\UserStatus;
use App\Models\Client;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            AssetSeeder::class,
        ]);

        // The test accounts have a known password, so a real website must never get them.
        if (app()->isProduction()) {
            return;
        }

        $employeeRole = Role::where('name', 'Employee')->firstOrFail();
        $ownerRole = Role::where('name', 'Office Owner')->firstOrFail();

        User::updateOrCreate(
            ['email' => 'owner@example.com'],
            [
                'role_id' => $ownerRole->id,
                'full_name' => 'Test Office Owner',
                'password' => 'password',
                'status' => UserStatus::Active,
            ],
        );

        $employee = User::updateOrCreate(
            ['email' => 'employee@example.com'],
            [
                'role_id' => $employeeRole->id,
                'full_name' => 'Test Employee',
                'password' => 'password',
                'status' => UserStatus::Active,
            ],
        );

        Client::updateOrCreate(
            ['email' => 'client@example.com'],
            [
                'full_name' => 'Test Client',
                'phone' => '0000000000',
                'password' => 'password',
                'status' => ClientStatus::Active,
                'created_by' => $employee->id,
            ],
        );
    }
}
