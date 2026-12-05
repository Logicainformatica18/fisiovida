<?php

namespace Tests\Feature\Auth;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * El registro público está desactivado: los usuarios los crea un administrador.
 */
class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_does_not_exist(): void
    {
        $this->get('/register')->assertNotFound();
    }

    public function test_users_cannot_register_by_post(): void
    {
        $this->post('/register', [
            'name' => 'Intruso',
            'email' => 'intruso@example.com',
            'password' => 'password123456',
            'password_confirmation' => 'password123456',
        ])->assertNotFound();

        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'intruso@example.com']);
    }

    public function test_command_creates_user_with_generated_password(): void
    {
        $this->artisan('usuario:crear', ['--nombre' => 'Admin', '--email' => 'admin@fisiovida.test', '--rol' => 'admin', '--generar' => true])
            ->expectsOutputToContain('Usuario creado: admin@fisiovida.test')
            ->assertSuccessful();

        $user = User::where('email', 'admin@fisiovida.test')->firstOrFail();
        $this->assertNotNull($user->email_verified_at);
        $this->assertSame(Role::Admin, $user->role);
    }

    public function test_command_rejects_duplicate_email_and_weak_password(): void
    {
        User::factory()->create(['email' => 'ya@fisiovida.test']);

        $this->artisan('usuario:crear', ['--nombre' => 'X', '--email' => 'ya@fisiovida.test', '--rol' => 'recepcion', '--password' => 'abcdefgh1234'])
            ->assertFailed();

        $this->artisan('usuario:crear', ['--nombre' => 'X', '--email' => 'nuevo@fisiovida.test', '--rol' => 'recepcion', '--password' => 'corta'])
            ->assertFailed();

        $this->artisan('usuario:crear', ['--nombre' => 'X', '--email' => 'nuevo@fisiovida.test', '--rol' => 'jefe', '--password' => 'abcdefgh1234'])
            ->assertFailed();

        $this->assertDatabaseMissing('users', ['email' => 'nuevo@fisiovida.test']);
    }

    public function test_command_creates_user_with_role(): void
    {
        $this->artisan('usuario:crear', ['--nombre' => 'Ana', '--email' => 'ana@fisiovida.test', '--rol' => 'fisioterapeuta', '--password' => 'ClaveSegura123'])
            ->expectsOutputToContain('rol Fisioterapeuta')
            ->assertSuccessful();

        $user = User::where('email', 'ana@fisiovida.test')->firstOrFail();
        $this->assertSame(Role::Fisioterapeuta, $user->role);
        $this->assertTrue($user->attends_patients);
    }
}
