<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

trait CreatesUsers
{
    protected function makeUser(string $role = User::ROLE_USER, array $attributes = []): User
    {
        $user = User::factory()->create($attributes);
        $user->roles()->attach(Role::firstOrCreate(['name' => $role])->id);

        return $user->load('roles');
    }

    protected function actingAsRole(string $role = User::ROLE_USER, ?array $abilities = null): User
    {
        $user = $this->makeUser($role);
        Sanctum::actingAs($user, $abilities ?? $user->tokenAbilities());

        return $user;
    }
}
