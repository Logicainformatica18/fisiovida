<?php

namespace Tests\Feature\Admin;

use App\Models\ConsentTemplate;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ConsentTemplateTest extends TestCase
{
    use RefreshDatabase;

    private function newVersion(array $overrides = []): array
    {
        return [
            'version' => '1.1',
            'title' => 'Consentimiento actualizado',
            'body' => str_repeat('Texto del consentimiento revisado por el abogado. ', 5).'{{clinica}}',
            ...$overrides,
        ];
    }

    public function test_only_admin_can_manage_the_template(): void
    {
        foreach (['fisioterapeuta', 'recepcion'] as $role) {
            $user = User::factory()->{$role}()->create();
            $this->actingAs($user)->get(route('admin.settings.consent'))->assertForbidden();
            $this->actingAs($user)->post(route('admin.settings.consent.store'), $this->newVersion())->assertForbidden();
        }

        $this->assertSame(1, ConsentTemplate::count());
    }

    public function test_admin_publishes_a_new_version_that_becomes_current(): void
    {
        $admin = User::factory()->admin()->create();
        $patient = Patient::factory()->withConsent()->create(); // firmó la 1.0

        $this->actingAs($admin)->get(route('admin.settings.consent.create'))
            ->assertInertia(fn (Assert $page) => $page->component('admin/settings/consent-create')->where('suggestedVersion', '1.1'));

        $this->actingAs($admin)->post(route('admin.settings.consent.store'), $this->newVersion())
            ->assertRedirect(route('admin.settings.consent'));

        $this->assertSame('1.1', ConsentTemplate::current()->version);
        $this->assertSame(1, ConsentTemplate::where('is_current', true)->count());

        // El consentimiento firmado con la 1.0 sigue vigente y apunta a su texto original.
        $this->assertTrue($patient->fresh()->hasActiveConsent());
        $this->assertSame('1.0', $patient->consents()->first()->template->version);
        $this->assertTrue(ConsentTemplate::where('version', '1.0')->first()->isLocked());
    }

    public function test_version_must_be_new_and_well_formed(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('admin.settings.consent.store'), $this->newVersion(['version' => '1.0']))
            ->assertSessionHasErrors('version');
        $this->actingAs($admin)->post(route('admin.settings.consent.store'), $this->newVersion(['version' => 'v2']))
            ->assertSessionHasErrors('version');
        $this->actingAs($admin)->post(route('admin.settings.consent.store'), $this->newVersion(['body' => 'corto']))
            ->assertSessionHasErrors('body');
    }

    public function test_anpd_number_is_saved_in_clinic_settings(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->put(route('admin.settings.clinic.update'), [
                'clinic_name' => 'FisioVida Terapia',
                'anpd_registration' => 'RNPDP-PJP-1234',
                'default_appointment_minutes' => 60,
                'active_patient_days' => 60,
            ])
            ->assertSessionHasNoErrors();

        $this->assertStringContainsString('RNPDP-PJP-1234', ConsentTemplate::current()->renderBody());
    }
}
