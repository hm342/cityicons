<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        Role::ensureDefaults();
        $superRoleId = Role::where('slug', 'super_admin')->value('id');

        User::updateOrCreate(
            ['email' => 'admin@cityicons.in'],
            [
                'name' => 'CityIcons Admin',
                'password' => Hash::make('password123'),
                'role' => 'super_admin',
                'role_id' => $superRoleId,
                'city_scope' => 'inherit',
            ]
        );
    }
}
