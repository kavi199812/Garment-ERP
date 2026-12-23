<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // Override in .env (SEED_ADMIN_PASSWORD / SEED_MANAGER_PASSWORD) and change after first login.
        $users = [
            [
                'name' => 'System Admin',
                'email' => 'admin@garment.test',
                'password' => env('SEED_ADMIN_PASSWORD', 'password'),
                'role' => User::ROLE_SUPER_ADMIN,
            ],
            [
                'name' => 'Factory Manager',
                'email' => 'manager@garment.test',
                'password' => env('SEED_MANAGER_PASSWORD', 'password'),
                'role' => User::ROLE_MANAGER,
            ],
        ];

        foreach ($users as $data) {
            $user = User::firstOrCreate(
                ['email' => $data['email']],
                [
                    'name' => $data['name'],
                    'password' => $data['password'], // hashed by the model cast
                    'is_active' => true,
                    'email_verified_at' => now(),
                ],
            );

            $user->syncRoles([$data['role']]);
        }
    }
}
