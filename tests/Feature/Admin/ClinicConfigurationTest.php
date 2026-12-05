<?php

namespace Tests\Feature\Admin;

use App\Models\BusinessHour;
use App\Models\ClinicClosure;
use App\Models\User;
use App\Support\ClinicSettings;
use App\Support\PeruHolidays;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ClinicConfigurationTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    private function weekPayload(array $overrides = []): array
    {
        $hours = [];
        foreach (range(1, 7) as $day) {
            $hours[] = [
                'day_of_week' => $day,
                'is_open' => $day <= 6,
                'opens_at' => $day <= 6 ? '09:00' : null,
                'closes_at' => $day <= 6 ? '18:00' : null,
            ];
        }

        foreach ($overrides as $index => $values) {
            $hours[$index] = [...$hours[$index], ...$values];
        }

        return ['hours' => $hours];
    }

    public function test_non_admins_cannot_access_configuration(): void
    {
        foreach (['fisioterapeuta', 'recepcion'] as $role) {
            $user = User::factory()->{$role}()->create();

            $this->actingAs($user)->get(route('admin.settings.clinic'))->assertForbidden();
            $this->actingAs($user)->put(route('admin.settings.clinic.update'), ['clinic_name' => 'X'])->assertForbidden();
            $this->actingAs($user)->get(route('admin.settings.hours'))->assertForbidden();
            $this->actingAs($user)->put(route('admin.settings.hours.update'), $this->weekPayload())->assertForbidden();
            $this->actingAs($user)->get(route('admin.settings.closures'))->assertForbidden();
            $this->actingAs($user)->post(route('admin.settings.closures.national'), ['year' => now()->year])->assertForbidden();
            $this->actingAs($user)->get(route('admin.settings.server'))->assertForbidden();
            $this->actingAs($user)->get(route('admin.audit.index'))->assertForbidden();
        }

        $this->assertSame(0, ClinicClosure::count());
    }

    public function test_default_settings_include_sixty_minute_appointments(): void
    {
        $this->actingAs($this->admin())
            ->get(route('admin.settings.clinic'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/settings/clinic')
                ->where('settings.clinic_name', 'FisioVida Terapia')
                ->where('settings.default_appointment_minutes', 60));
    }

    public function test_admin_can_update_clinic_settings(): void
    {
        $this->actingAs($this->admin())
            ->put(route('admin.settings.clinic.update'), [
                'clinic_name' => 'FisioVida Terapia',
                'ruc' => '20123456789',
                'address' => 'Av. Siempre Viva 123, Lima',
                'phone' => '01 234 5678',
                'email' => 'contacto@fisiovida.test',
                'receipt_footer' => 'Gracias por su preferencia.',
                'default_appointment_minutes' => 45,
                'active_patient_days' => 90,
            ])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $this->assertSame(45, ClinicSettings::get('default_appointment_minutes'));
        $this->assertSame('20123456789', ClinicSettings::get('ruc'));
    }

    public function test_clinic_settings_are_validated(): void
    {
        $this->actingAs($this->admin())
            ->put(route('admin.settings.clinic.update'), [
                'clinic_name' => '',
                'ruc' => '123',
                'default_appointment_minutes' => 5,
                'active_patient_days' => 1000,
            ])
            ->assertSessionHasErrors(['clinic_name', 'ruc', 'default_appointment_minutes', 'active_patient_days']);
    }

    public function test_default_business_hours_are_seeded(): void
    {
        $this->assertSame('20:00:00', BusinessHour::where('day_of_week', 1)->value('closes_at'));
        $this->assertSame('13:00:00', BusinessHour::where('day_of_week', 6)->value('closes_at'));
        $this->assertFalse(BusinessHour::where('day_of_week', 7)->first()->is_open);
    }

    public function test_admin_can_update_business_hours(): void
    {
        $this->actingAs($this->admin())
            ->put(route('admin.settings.hours.update'), $this->weekPayload([6 => ['is_open' => true, 'opens_at' => '09:00', 'closes_at' => '12:00']]))
            ->assertSessionHasNoErrors();

        $monday = BusinessHour::where('day_of_week', 1)->first();
        $this->assertSame('09:00:00', $monday->opens_at);
        $this->assertSame('18:00:00', $monday->closes_at);
        $this->assertTrue(BusinessHour::where('day_of_week', 7)->first()->is_open);
    }

    public function test_closing_time_must_be_after_opening_time(): void
    {
        $this->actingAs($this->admin())
            ->put(route('admin.settings.hours.update'), $this->weekPayload([0 => ['opens_at' => '18:00', 'closes_at' => '09:00']]))
            ->assertSessionHasErrors('hours.0.closes_at');

        $this->actingAs($this->admin())
            ->put(route('admin.settings.hours.update'), $this->weekPayload([1 => ['opens_at' => null]]))
            ->assertSessionHasErrors('hours.1.opens_at');

        $this->assertSame('08:00:00', BusinessHour::where('day_of_week', 1)->value('opens_at'));
    }

    public function test_admin_can_add_and_delete_a_closure(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post(route('admin.settings.closures.store'), ['date' => '2026-12-31', 'reason' => 'Inventario'])
            ->assertSessionHasNoErrors();

        $this->actingAs($admin)
            ->post(route('admin.settings.closures.store'), ['date' => '2026-12-31', 'reason' => 'Duplicado'])
            ->assertSessionHasErrors('date');

        $closure = ClinicClosure::firstOrFail();
        $this->assertSame('2026-12-31', $closure->date->toDateString());

        $this->actingAs($admin)->delete(route('admin.settings.closures.destroy', $closure))->assertSessionHas('success');
        $this->assertSame(0, ClinicClosure::count());
    }

    public function test_loading_national_holidays_does_not_duplicate_dates(): void
    {
        Carbon::setTestNow('2026-12-05 10:00:00');
        $admin = $this->admin();
        $expected = count(PeruHolidays::forYear(2027));

        // Ya existe Navidad 2027 con otro motivo: se respeta.
        ClinicClosure::create(['date' => '2027-12-25', 'reason' => 'Navidad (cerrado)']);

        $this->actingAs($admin)
            ->post(route('admin.settings.closures.national'), ['year' => 2027])
            ->assertRedirect(route('admin.settings.closures', ['year' => 2027]))
            ->assertSessionHas('success');

        $this->assertSame($expected, ClinicClosure::whereYear('date', 2027)->count());
        $this->assertSame('Navidad (cerrado)', ClinicClosure::where('date', '2027-12-25')->value('reason'));

        // Repetir no agrega nada.
        $this->actingAs($admin)->post(route('admin.settings.closures.national'), ['year' => 2027]);
        $this->assertSame($expected, ClinicClosure::whereYear('date', 2027)->count());
    }

    public function test_national_holidays_only_for_current_or_next_year(): void
    {
        Carbon::setTestNow('2026-12-05 10:00:00');

        $this->actingAs($this->admin())
            ->post(route('admin.settings.closures.national'), ['year' => 2025])
            ->assertSessionHasErrors('year');

        $this->actingAs($this->admin())
            ->post(route('admin.settings.closures.national'), ['year' => 2028])
            ->assertSessionHasErrors('year');

        $this->actingAs($this->admin())
            ->post(route('admin.settings.closures.national'), ['year' => 2026])
            ->assertSessionHasNoErrors();

        $this->assertTrue(ClinicClosure::where('date', '2026-07-28')->exists());
    }

    public function test_server_status_page_shows_limits_and_cron(): void
    {
        $this->artisan('schedule:run')->assertSuccessful();

        $this->actingAs($this->admin())
            ->get(route('admin.settings.server'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/settings/server')
                ->where('media.max_video_mb', 100)
                ->where('media.max_image_mb', 10)
                ->where('scheduler.ok', true)
                ->has('php.upload_max_filesize'));
    }
}
