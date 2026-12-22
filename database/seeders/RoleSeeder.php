<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([User::ROLE_USER, User::ROLE_ADMIN] as $name) {
            Role::firstOrCreate(['name' => $name]);
        }
    }
}
