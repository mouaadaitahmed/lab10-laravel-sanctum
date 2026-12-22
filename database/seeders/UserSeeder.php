<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $accounts = [
            ['name' => 'Administrateur', 'email' => 'admin@example.com', 'password' => 'Admin123!', 'role' => User::ROLE_ADMIN],
            ['name' => 'Utilisateur', 'email' => 'user@example.com', 'password' => 'User123!', 'role' => User::ROLE_USER],
        ];

        foreach ($accounts as $account) {
            $user = User::firstOrCreate(
                ['email' => $account['email']],
                ['name' => $account['name'], 'password' => Hash::make($account['password'])],
            );

            $user->roles()->syncWithoutDetaching([
                Role::firstOrCreate(['name' => $account['role']])->id,
            ]);
        }
    }
}
