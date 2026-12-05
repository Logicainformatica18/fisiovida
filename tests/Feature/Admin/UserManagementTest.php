<?php

namespace Tests\Feature\Admin;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'TemporalSegura2026';

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    private function validPayload(array $overrides = []): array
    {
        return [
            'name' => 'Ana Torres',
            'email' => 'ana@fisiovida.test',
            'phone' => '987 654 321',
            'role' => 'fisioterapeuta',
            'attends_patients' => true,
            'agenda_color' => '#22c55e',
            'password' => self::PASSWORD,
            'password_confirmation' => self::PASSWORD,
            ...$overrides,
        ];
    }

    public function test_admin_can_list_and_filter_users(): void
    {
        $admin = $this->admin();
        User::factory()->fisioterapeuta()->create(['name' => 'Lucía Fisio']);
        User::factory()->recepcion()->create(['name' => 'Rosa Recepción']);

        $this->actingAs($admin)
            ->get(route('admin.users.index', ['role' => 'fisioterapeuta']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/users/index')
                ->has('users.data', 1)
                ->where('users.data.0.name', 'Lucía Fisio')
                ->where('users.data.0.role_label', 'Fisioterapeuta'));

        $this->actingAs($admin)
            ->get(route('admin.users.index', ['search' => 'Rosa']))
            ->assertInertia(fn (Assert $page) => $page->has('users.data', 1)->where('users.data.0.name', 'Rosa Recepción'));
    }

    public static function nonAdminRoles(): array
    {
        return [
            'fisioterapeuta' => ['fisioterapeuta'],
            'recepcion' => ['recepcion'],
        ];
    }

    #[DataProvider('nonAdminRoles')]
    public function test_non_admins_cannot_manage_users(string $role): void
    {
        $actor = User::factory()->{$role}()->create();
        $other = User::factory()->create();

        $this->actingAs($actor)->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($actor)->get(route('admin.users.create'))->assertForbidden();
        $this->actingAs($actor)->post(route('admin.users.store'), $this->validPayload())->assertForbidden();
        $this->actingAs($actor)->get(route('admin.users.edit', $other))->assertForbidden();
        $this->actingAs($actor)->put(route('admin.users.update', $other), $this->validPayload(['role' => 'admin']))->assertForbidden();
        $this->actingAs($actor)->patch(route('admin.users.toggle-active', $other))->assertForbidden();
        $this->actingAs($actor)->put(route('admin.users.reset-password', $other), [
            'password' => self::PASSWORD, 'password_confirmation' => self::PASSWORD,
        ])->assertForbidden();

        $this->assertDatabaseMissing('users', ['email' => 'ana@fisiovida.test']);
        $this->assertSame(Role::Recepcion, $other->fresh()->role);
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('admin.users.index'))->assertRedirect(route('login'));
    }

    public function test_admin_can_create_a_user_who_must_change_password(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.users.store'), $this->validPayload(['email' => 'Ana@FisioVida.test']))
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('success');

        $user = User::where('email', 'ana@fisiovida.test')->firstOrFail();
        $this->assertSame(Role::Fisioterapeuta, $user->role);
        $this->assertTrue($user->attends_patients);
        $this->assertTrue($user->must_change_password);
        $this->assertTrue($user->is_active);
        $this->assertTrue(Hash::check(self::PASSWORD, $user->password));
        $this->assertSame('#22c55e', $user->agenda_color);
    }

    public function test_creating_a_user_validates_input(): void
    {
        $admin = $this->admin();
        User::factory()->create(['email' => 'ana@fisiovida.test']);

        $this->actingAs($admin)
            ->post(route('admin.users.store'), $this->validPayload([
                'role' => 'jefe',
                'agenda_color' => 'rojo',
                'password' => 'corta',
                'password_confirmation' => 'otra',
            ]))
            ->assertSessionHasErrors(['email', 'role', 'agenda_color', 'password']);

        $this->assertSame(2, User::count());
    }

    public function test_reception_never_attends_patients(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.users.store'), $this->validPayload(['role' => 'recepcion', 'attends_patients' => true]));

        $this->assertFalse(User::where('email', 'ana@fisiovida.test')->first()->attends_patients);
    }

    public function test_physiotherapist_always_attends_patients(): void
    {
        $admin = $this->admin();
        $fisio = User::factory()->fisioterapeuta()->create();

        $this->actingAs($admin)
            ->put(route('admin.users.update', $fisio), $this->validPayload(['email' => $fisio->email, 'attends_patients' => false]))
            ->assertSessionHasNoErrors();

        $this->assertTrue($fisio->fresh()->attends_patients);
    }

    public function test_admin_can_update_a_user(): void
    {
        $admin = $this->admin();
        $user = User::factory()->recepcion()->create();

        $this->actingAs($admin)
            ->put(route('admin.users.update', $user), [
                'name' => 'Nombre Nuevo',
                'email' => 'nuevo@fisiovida.test',
                'phone' => null,
                'role' => 'admin',
                'attends_patients' => false,
                'agenda_color' => null,
            ])
            ->assertRedirect(route('admin.users.index'));

        $user->refresh();
        $this->assertSame('Nombre Nuevo', $user->name);
        $this->assertSame(Role::Admin, $user->role);
        $this->assertFalse($user->attends_patients);
        $this->assertSame($admin->id, $user->updated_by);
    }

    public function test_admin_cannot_remove_own_admin_role(): void
    {
        $admin = $this->admin();
        User::factory()->admin()->create(); // hay otro admin, igual no puede degradarse a sí mismo

        $this->actingAs($admin)
            ->put(route('admin.users.update', $admin), $this->validPayload(['email' => $admin->email, 'role' => 'recepcion']))
            ->assertSessionHasErrors('role');

        $this->assertTrue($admin->fresh()->isAdmin());
    }

    public function test_admin_can_demote_another_admin_while_one_remains(): void
    {
        $actor = $this->admin();
        $other = User::factory()->admin()->create();

        $this->actingAs($actor)
            ->put(route('admin.users.update', $other), $this->validPayload(['email' => $other->email, 'role' => 'recepcion']))
            ->assertSessionHasNoErrors();

        $this->assertSame(Role::Recepcion, $other->fresh()->role);
    }

    public function test_admin_can_deactivate_and_reactivate_a_user(): void
    {
        $admin = $this->admin();
        $user = User::factory()->fisioterapeuta()->create();

        $this->actingAs($admin)->patch(route('admin.users.toggle-active', $user))->assertSessionHas('success');
        $this->assertFalse($user->fresh()->is_active);

        $this->actingAs($admin)->patch(route('admin.users.toggle-active', $user))->assertSessionHas('success');
        $this->assertTrue($user->fresh()->is_active);
    }

    public function test_admin_cannot_deactivate_themselves(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->patch(route('admin.users.toggle-active', $admin))
            ->assertSessionHas('error', 'No puedes desactivar tu propia cuenta.');

        $this->assertTrue($admin->fresh()->is_active);
    }

    public function test_the_last_active_admin_cannot_be_deactivated(): void
    {
        // Un admin inactivo intentándolo es imposible (no entra), así que se prueba
        // la regla directamente sobre el modelo y el caso con dos admins.
        $admin = $this->admin();
        $other = User::factory()->admin()->create();

        $this->assertFalse($admin->isLastActiveAdmin());

        $this->actingAs($admin)->patch(route('admin.users.toggle-active', $other))->assertSessionHas('success');
        $this->assertFalse($other->fresh()->is_active);
        $this->assertTrue($admin->fresh()->isLastActiveAdmin());
    }

    public function test_admin_can_reset_a_password_and_force_a_change(): void
    {
        $admin = $this->admin();
        $user = User::factory()->recepcion()->create();

        $this->actingAs($admin)
            ->put(route('admin.users.reset-password', $user), [
                'password' => self::PASSWORD,
                'password_confirmation' => self::PASSWORD,
            ])
            ->assertSessionHas('success');

        $user->refresh();
        $this->assertTrue(Hash::check(self::PASSWORD, $user->password));
        $this->assertTrue($user->must_change_password);
    }

    public function test_reset_password_requires_a_strong_confirmed_password(): void
    {
        $admin = $this->admin();
        $user = User::factory()->create();

        $this->actingAs($admin)
            ->put(route('admin.users.reset-password', $user), ['password' => 'solo-letras-aqui', 'password_confirmation' => 'solo-letras-aqui'])
            ->assertSessionHasErrors('password');

        $this->assertFalse($user->fresh()->must_change_password);
    }

    public function test_admin_cannot_reset_own_password_from_admin_panel(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->put(route('admin.users.reset-password', $admin), ['password' => self::PASSWORD, 'password_confirmation' => self::PASSWORD])
            ->assertSessionHas('error');

        $this->assertFalse($admin->fresh()->must_change_password);
    }
}
