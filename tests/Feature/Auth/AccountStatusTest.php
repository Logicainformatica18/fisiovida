<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/** Cuentas desactivadas y cambio obligatorio de la contraseña temporal. */
class AccountStatusTest extends TestCase
{
    use RefreshDatabase;

    public function test_inactive_users_cannot_log_in(): void
    {
        $user = User::factory()->inactive()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors(['email' => __('auth.inactive')]);

        $this->assertGuest();
    }

    public function test_inactive_user_with_wrong_password_gets_the_generic_message(): void
    {
        $user = User::factory()->inactive()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'incorrecta'])
            ->assertSessionHasErrors(['email' => __('auth.failed')]);
    }

    public function test_a_deactivated_user_is_logged_out_on_next_request(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get('/dashboard')->assertOk();

        $user->is_active = false;
        $user->save();

        $this->get('/dashboard')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_user_with_temporary_password_is_sent_to_the_change_screen(): void
    {
        $user = User::factory()->mustChangePassword()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'password']);
        $this->assertAuthenticatedAs($user);

        $this->get('/dashboard')->assertRedirect(route('password.force'));
        $this->get('/settings/profile')->assertRedirect(route('password.force'));
        $this->get(route('admin.users.index'))->assertRedirect(route('password.force'));

        $this->get(route('password.force'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('auth/force-password-change'));
    }

    public function test_user_with_temporary_password_can_still_log_out(): void
    {
        $user = User::factory()->mustChangePassword()->create();

        $this->actingAs($user)->post('/logout')->assertRedirect('/');
        $this->assertGuest();
    }

    public function test_user_can_set_a_new_password_and_continue(): void
    {
        $user = User::factory()->mustChangePassword()->create();

        $this->actingAs($user)
            ->put(route('password.force.update'), [
                'password' => 'MiClavePropia2026',
                'password_confirmation' => 'MiClavePropia2026',
            ])
            ->assertRedirect(route('dashboard'));

        $user->refresh();
        $this->assertFalse($user->must_change_password);
        $this->assertTrue(Hash::check('MiClavePropia2026', $user->password));

        $this->actingAs($user)->get('/dashboard')->assertOk();
    }

    public function test_new_password_must_be_strong_confirmed_and_different(): void
    {
        $user = User::factory()->mustChangePassword()->create(['password' => 'TemporalSegura2026']);

        $this->actingAs($user)
            ->put(route('password.force.update'), ['password' => 'corta', 'password_confirmation' => 'corta'])
            ->assertSessionHasErrors('password');

        $this->actingAs($user)
            ->put(route('password.force.update'), ['password' => 'MiClavePropia2026', 'password_confirmation' => 'OtraClave2026x'])
            ->assertSessionHasErrors('password');

        $this->actingAs($user)
            ->put(route('password.force.update'), ['password' => 'TemporalSegura2026', 'password_confirmation' => 'TemporalSegura2026'])
            ->assertSessionHasErrors('password');

        $this->assertTrue($user->fresh()->must_change_password);
    }

    public function test_change_screen_redirects_when_no_change_is_pending(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('password.force'))
            ->assertRedirect(route('dashboard'));
    }

    public function test_resetting_by_email_link_clears_the_temporary_flag(): void
    {
        $user = User::factory()->mustChangePassword()->create();
        $token = app('auth.password.broker')->createToken($user);

        $this->post('/reset-password', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'MiClavePropia2026',
            'password_confirmation' => 'MiClavePropia2026',
        ])->assertSessionHasNoErrors();

        $this->assertFalse($user->fresh()->must_change_password);
    }
}
