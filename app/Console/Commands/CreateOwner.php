<?php

namespace App\Console\Commands;

use App\Enums\UserStatus;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\AssetSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

/** There is no registration page, so a new installation needs this once for the first person who can log in. */
class CreateOwner extends Command
{
    protected $signature = 'owner:create';

    protected $description = 'Prepare the roles and assets, and create an Office Owner account.';

    public function handle(): int
    {
        $data = [
            'full_name' => $this->ask('Full name'),
            'email' => $this->ask('Email'),
            'password' => $this->secret('Password (at least 8 characters, it is not shown)'),
            'password_confirmation' => $this->secret('Password again'),
        ];

        $validator = Validator::make($data, [
            'full_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        // Both only add what is missing.
        $this->callSilently('db:seed', ['--class' => RoleSeeder::class, '--force' => true]);
        $this->callSilently('db:seed', ['--class' => AssetSeeder::class, '--force' => true]);

        User::query()->create([
            'role_id' => Role::query()->where('name', 'Office Owner')->sole()->id,
            'full_name' => $data['full_name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'status' => UserStatus::Active,
        ]);
        $this->info('The Office Owner account is ready. Log in at '.route('login').'.');

        return self::SUCCESS;
    }
}
