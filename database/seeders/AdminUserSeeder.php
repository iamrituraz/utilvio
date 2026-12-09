<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use App\Models\UserPreference;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $superAdminRole = Role::query()->where('slug', 'super-admin')->first();
        $userRole = Role::query()->where('slug', 'user')->first();

        $admin = User::query()->updateOrCreate(
            ['email' => 'admin@toolforge.local'],
            [
                'name' => 'Platform Admin',
                'password' => Hash::make('Admin@123456!'),
                'email_verified_at' => now(),
                'status' => 'active',
            ]
        );

        if ($superAdminRole) {
            $admin->roles()->syncWithoutDetaching([$superAdminRole->id]);
        }

        UserPreference::query()->firstOrCreate(
            ['user_id' => $admin->id],
            ['theme' => 'light', 'currency' => 'USD', 'timezone' => 'UTC', 'language' => 'en']
        );

        $member = User::query()->updateOrCreate(
            ['email' => 'user@toolforge.local'],
            [
                'name' => 'Demo Free User',
                'password' => Hash::make('User@123456!'),
                'email_verified_at' => now(),
                'status' => 'active',
            ]
        );

        if ($userRole) {
            $member->roles()->syncWithoutDetaching([$userRole->id]);
        }

        UserPreference::query()->firstOrCreate(
            ['user_id' => $member->id],
            ['theme' => 'light', 'currency' => 'USD', 'timezone' => 'UTC', 'language' => 'en']
        );
    }
}
