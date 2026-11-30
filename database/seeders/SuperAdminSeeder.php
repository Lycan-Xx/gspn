<?php

namespace Database\Seeders;

use App\Enums\AccountStatus;
use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Creates the first Super Admin from GSPN_SUPER_ADMIN_* in .env.
 * Email one-time-code MFA is switched on from the start.
 */
class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = config('gspn.super_admin.email');

        if (blank($email)) {
            $this->command?->warn('GSPN_SUPER_ADMIN_EMAIL is not set; skipping super admin.');

            return;
        }

        $password = config('gspn.super_admin.password');
        $generated = blank($password);
        $password = $generated ? Str::password(20) : $password;

        $user = User::firstOrNew(['email' => mb_strtolower($email)]);
        $isNew = ! $user->exists;

        $user->forceFill([
            'name' => config('gspn.super_admin.name'),
            'role' => Role::SuperAdmin,
            'status' => AccountStatus::Active,
            'email_verified_at' => $user->email_verified_at ?? now(),
            'has_email_authentication' => true,
        ]);

        if ($isNew) {
            $user->password = $password;
        }

        $user->save();

        if ($isNew && $generated) {
            $this->command?->info("Super admin {$user->email} created with password: {$password}");
            $this->command?->warn('Store it in a password manager and change it after first sign-in.');
        }
    }
}
