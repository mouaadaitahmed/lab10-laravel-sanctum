<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use CreatesUsers, RefreshDatabase;

    public function test_register_forces_user_role_and_returns_token(): void
    {
        Role::create(['name' => User::ROLE_ADMIN]);

        $response = $this->postJson('/api/auth/register', [
            'name' => 'Mouaad',
            'email' => 'mouaad@example.com',
            'password' => 'Secret123!',
            'password_confirmation' => 'Secret123!',
            'role' => User::ROLE_ADMIN,
        ]);

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Inscription réussie')
            ->assertJsonPath('data.user.email', 'mouaad@example.com')
            ->assertJsonPath('data.user.roles.0', User::ROLE_USER)
            ->assertJsonStructure(['data' => ['user', 'token']]);

        $user = User::where('email', 'mouaad@example.com')->firstOrFail();
        $this->assertTrue($user->hasRole(User::ROLE_USER));
        $this->assertFalse($user->isAdmin());
        $this->assertTrue(Hash::check('Secret123!', $user->password));

        $this->withToken($response->json('data.token'))
            ->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('data.email', 'mouaad@example.com')
            ->assertJsonMissingPath('data.password');
    }

    public function test_register_duplicate_email_and_short_password_are_422(): void
    {
        $this->makeUser(User::ROLE_USER, ['email' => 'deja@example.com']);

        $this->postJson('/api/auth/register', [
            'name' => 'Autre',
            'email' => 'deja@example.com',
            'password' => 'Secret123!',
            'password_confirmation' => 'Secret123!',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['email'])
            ->assertJsonPath('errors.email.0', 'Cette adresse e-mail est déjà utilisée.');

        $this->postJson('/api/auth/register', [
            'name' => 'Court',
            'email' => 'court@example.com',
            'password' => 'court',
            'password_confirmation' => 'court',
        ])->assertUnprocessable()->assertJsonValidationErrors(['password']);
    }

    public function test_login_wrong_credentials_are_generic_401(): void
    {
        $this->makeUser(User::ROLE_USER, [
            'email' => 'user@example.com',
            'password' => Hash::make('User123!'),
        ]);

        $this->postJson('/api/auth/login', [
            'email' => 'user@example.com',
            'password' => 'mauvais-mot-de-passe',
        ])->assertUnauthorized()
            ->assertExactJson(['success' => false, 'message' => 'Identifiants incorrects']);

        $this->postJson('/api/auth/login', [
            'email' => 'inconnu@example.com',
            'password' => 'User123!',
        ])->assertUnauthorized()
            ->assertJsonPath('message', 'Identifiants incorrects');
    }

    public function test_login_me_logout_and_token_reuse(): void
    {
        $this->makeUser(User::ROLE_ADMIN, [
            'email' => 'admin@example.com',
            'password' => Hash::make('Admin123!'),
        ]);

        $login = $this->postJson('/api/auth/login', [
            'email' => 'admin@example.com',
            'password' => 'Admin123!',
        ])->assertOk()
            ->assertJsonPath('data.user.roles.0', User::ROLE_ADMIN);

        $token = $login->json('data.token');

        $this->withToken($token)->getJson('/api/auth/me')
            ->assertOk()->assertJsonPath('data.email', 'admin@example.com');

        $this->withToken($token)->postJson('/api/auth/logout')
            ->assertOk()->assertJsonPath('message', 'Déconnexion réussie');

        $this->app['auth']->forgetGuards();

        $this->withToken($token)->getJson('/api/auth/me')
            ->assertUnauthorized()
            ->assertExactJson(['success' => false, 'message' => 'Non authentifié']);
    }

    public function test_me_without_token_is_401_json(): void
    {
        $this->getJson('/api/auth/me')
            ->assertUnauthorized()
            ->assertExactJson(['success' => false, 'message' => 'Non authentifié']);
    }
}
