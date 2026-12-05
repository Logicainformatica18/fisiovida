<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\ClinicClosure;
use App\Models\User;
use App\Support\ClinicSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use LogicException;
use Tests\TestCase;

class AuditTest extends TestCase
{
    use RefreshDatabase;

    public function test_created_by_and_updated_by_are_filled_automatically(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);

        $closure = ClinicClosure::create(['date' => '2026-12-31', 'reason' => 'Inventario']);
        $this->assertSame($admin->id, $closure->created_by);
        $this->assertSame($admin->id, $closure->updated_by);

        $other = User::factory()->admin()->create();
        $this->actingAs($other);
        $closure->update(['reason' => 'Inventario anual']);

        $this->assertSame($admin->id, $closure->fresh()->created_by);
        $this->assertSame($other->id, $closure->fresh()->updated_by);
    }

    public function test_changes_are_logged_with_field_names_only(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->create(['name' => 'Nombre Original']);

        $this->actingAs($admin)->put(route('admin.users.reset-password', $user), [
            'password' => 'TemporalSegura2026',
            'password_confirmation' => 'TemporalSegura2026',
        ]);

        $log = AuditLog::where('event', 'updated')->where('auditable_type', 'user')->where('auditable_id', $user->id)->latest('id')->firstOrFail();

        $this->assertSame($admin->id, $log->user_id);
        $this->assertEqualsCanonicalizing(['password', 'must_change_password'], $log->changed_fields);

        // Nunca se guardan valores: ni la contraseña, ni su hash, ni otros datos.
        $raw = json_encode(AuditLog::all()->toArray());
        $this->assertStringNotContainsString('TemporalSegura2026', $raw);
        $this->assertStringNotContainsString($user->fresh()->password, $raw);
        $this->assertStringNotContainsString('Nombre Original', $raw);
    }

    public function test_settings_changes_are_logged_by_key(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        ClinicSettings::set(['ruc' => '20123456789', 'clinic_name' => 'FisioVida Terapia']);

        $log = AuditLog::where('auditable_type', 'clinic_settings')->firstOrFail();
        $this->assertSame(['ruc'], $log->changed_fields); // el nombre no cambió
    }

    public function test_logins_logouts_and_failed_attempts_are_logged(): void
    {
        $user = User::factory()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'incorrecta']);
        $this->post('/login', ['email' => $user->email, 'password' => 'password']);
        $this->post('/logout');

        $failed = AuditLog::where('event', 'login_failed')->firstOrFail();
        $this->assertSame($user->email, $failed->meta['email']);
        $this->assertStringNotContainsString('incorrecta', json_encode($failed->toArray()));

        $this->assertTrue(AuditLog::where('event', 'login')->where('user_id', $user->id)->exists());
        $this->assertTrue(AuditLog::where('event', 'logout')->where('user_id', $user->id)->exists());
    }

    public function test_audit_log_is_immutable(): void
    {
        $log = AuditLog::create(['event' => 'login']);

        $this->expectException(LogicException::class);
        $log->update(['event' => 'logout']);
    }

    public function test_admin_can_browse_and_filter_the_audit_log(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);
        ClinicClosure::create(['date' => '2026-12-31', 'reason' => 'Inventario']);

        $this->get(route('admin.audit.index', ['type' => 'clinic_closure', 'event' => 'created']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/audit/index')
                ->has('logs.data', 1)
                ->where('logs.data.0.type_label', 'Feriado o cierre')
                ->where('logs.data.0.user', $admin->name));
    }
}
