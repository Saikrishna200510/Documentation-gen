<?php

namespace App\Console\Commands;

use App\Models\Role;
use App\Models\User;
use App\Models\UserProfile;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class CreateSuperAdmin extends Command
{
    protected $signature = 'sl:create-admin {--email=admin@slitsolutions.in} {--name=SL IT Solutions Admin} {--password=}';

    protected $description = 'Create or update a Super Admin account with generated or specified credentials';

    public function handle(): int
    {
        $role = Role::firstOrCreate(
            ['slug' => 'super_admin'],
            ['name' => 'Super Admin', 'description' => 'Full platform administration and settings control']
        );

        $email = strtolower(trim((string) $this->option('email')));
        $name = trim((string) $this->option('name'));
        $password = (string) $this->option('password');

        if ($password === '') {
            $password = 'SL#' . Str::random(6) . '!' . random_int(1000, 9999) . 'aA';
        }

        $user = User::updateOrCreate(
            ['email' => $email],
            [
                'role_id' => $role->id,
                'name' => $name,
                'password' => Hash::make($password),
                'is_active' => true,
                'email_verified_at' => now(),
            ]
        );

        UserProfile::updateOrCreate(
            ['user_id' => $user->id],
            ['phone' => '+91 54156872', 'organization' => 'SL IT Solutions']
        );

        $this->info('Super Admin credentials generated successfully:');
        $this->line('Email:    ' . $email);
        $this->line('Password: ' . $password);

        return self::SUCCESS;
    }
}
