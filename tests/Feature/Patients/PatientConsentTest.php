<?php

namespace Tests\Feature\Patients;

use App\Models\AuditLog;
use App\Models\ConsentTemplate;
use App\Models\Patient;
use App\Models\PatientConsent;
use App\Models\User;
use App\Support\ClinicSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PatientConsentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('clinic');
    }

    private function register(Patient $patient, array $overrides = [], ?User $user = null)
    {
        return $this->actingAs($user ?? User::factory()->recepcion()->create())->post(route('patients.consents.store', $patient), [
            'signed_by' => 'paciente',
            'accepted_at' => now()->subHour()->format('Y-m-d\TH:i'),
            'accepts_data_processing' => true,
            'accepts_media' => true,
            'accepts_reminders' => false,
            ...$overrides,
        ]);
    }

    public function test_version_1_template_is_installed_with_the_approved_regulation(): void
    {
        $template = ConsentTemplate::current();

        $this->assertSame('1.0', $template->version);
        $this->assertStringContainsString('Decreto Supremo N.° 016-2024-JUS', $template->body);
    }

    public function test_rendered_template_uses_clinic_data_and_pending_anpd_number(): void
    {
        ClinicSettings::set(['ruc' => '20123456789']);
        $body = ConsentTemplate::current()->renderBody();

        $this->assertStringContainsString('FisioVida Terapia, con RUC 20123456789', $body);
        $this->assertStringContainsString('con el N.° [en trámite]', $body);
        $this->assertStringNotContainsString('{{', $body);

        ClinicSettings::set(['anpd_registration' => 'RNPDP-PJP-1234']);
        $this->assertStringContainsString('con el N.° RNPDP-PJP-1234', ConsentTemplate::current()->renderBody());
    }

    public function test_reception_can_register_a_consent_with_signed_document(): void
    {
        $patient = Patient::factory()->create();

        $this->register($patient, ['document' => UploadedFile::fake()->create('firma.pdf', 300, 'application/pdf')])
            ->assertRedirect(route('patients.consents.index', $patient))
            ->assertSessionHasNoErrors();

        $consent = PatientConsent::firstOrFail();
        $this->assertTrue($patient->fresh()->hasActiveConsent());
        $this->assertTrue($patient->fresh()->hasMediaConsent());
        $this->assertSame($patient->full_name, $consent->signer_name);
        $this->assertSame('1.0', $consent->template->version);

        Storage::disk('clinic')->assertExists($consent->document_path);
        $this->assertStringStartsWith("patients/{$patient->id}/consents/", $consent->document_path);
        $this->assertStringNotContainsString('firma', $consent->document_path); // nunca el nombre original
        $this->assertSame('firma.pdf', $consent->document_original_name);
    }

    public function test_data_processing_acceptance_is_mandatory(): void
    {
        $patient = Patient::factory()->create();

        $this->register($patient, ['accepts_data_processing' => false])->assertSessionHasErrors('accepts_data_processing');
        $this->assertFalse($patient->fresh()->hasActiveConsent());
    }

    public function test_signature_date_cannot_be_in_the_future(): void
    {
        $this->register(Patient::factory()->create(), ['accepted_at' => now()->addDay()->format('Y-m-d\TH:i')])
            ->assertSessionHasErrors('accepted_at');
    }

    public function test_minors_must_be_signed_by_the_guardian(): void
    {
        $minor = Patient::factory()->minor()->create();

        $this->register($minor)->assertSessionHasErrors('signed_by');

        $this->register($minor, ['signed_by' => 'apoderado'])->assertSessionHasNoErrors();
        $consent = PatientConsent::firstOrFail();
        $this->assertSame($minor->guardian_name, $consent->signer_name);
        $this->assertSame('madre', $consent->signer_relationship->value);
    }

    public function test_guardian_signature_needs_a_registered_guardian(): void
    {
        $this->register(Patient::factory()->create(), ['signed_by' => 'apoderado'])->assertSessionHasErrors('signed_by');
    }

    public function test_document_type_and_size_are_validated(): void
    {
        $patient = Patient::factory()->create();

        $this->register($patient, ['document' => UploadedFile::fake()->create('virus.exe', 10, 'application/x-msdownload')])
            ->assertSessionHasErrors('document');
        $this->register($patient, ['document' => UploadedFile::fake()->create('grande.pdf', 11 * 1024, 'application/pdf')])
            ->assertSessionHasErrors('document');

        $this->assertSame(0, PatientConsent::count());
    }

    public function test_media_consent_requires_the_specific_authorization(): void
    {
        $patient = Patient::factory()->create();
        $this->register($patient, ['accepts_media' => false]);

        $this->assertTrue($patient->fresh()->hasActiveConsent());
        $this->assertFalse($patient->fresh()->hasMediaConsent());
    }

    public function test_revoking_leaves_the_patient_without_consent(): void
    {
        $patient = Patient::factory()->withConsent()->create();
        $consent = $patient->consents()->first();
        $user = User::factory()->fisioterapeuta()->create();

        $this->actingAs($user)
            ->patch(route('patients.consents.revoke', [$patient, $consent]), ['reason' => ''])
            ->assertSessionHasErrors('reason');

        $this->actingAs($user)
            ->patch(route('patients.consents.revoke', [$patient, $consent]), ['reason' => 'Solicitud escrita del paciente'])
            ->assertSessionHas('success');

        $consent->refresh();
        $this->assertNotNull($consent->revoked_at);
        $this->assertSame($user->id, $consent->revoked_by);
        $this->assertFalse($patient->fresh()->hasActiveConsent());
        $this->assertFalse($patient->fresh()->hasMediaConsent());
    }

    public function test_a_new_consent_replaces_the_previous_one(): void
    {
        $patient = Patient::factory()->withConsent(media: true)->create();
        $this->register($patient, ['accepts_media' => false]);

        $this->assertSame(2, $patient->consents()->count());
        $this->assertFalse($patient->fresh()->hasMediaConsent());
    }

    public function test_signed_document_is_served_only_with_a_valid_signature(): void
    {
        $patient = Patient::factory()->create();
        $this->register($patient, ['document' => UploadedFile::fake()->image('firma.jpg')]);
        $consent = PatientConsent::firstOrFail();
        $user = User::factory()->recepcion()->create();

        $unsigned = route('patients.consents.document', [$patient, $consent]);
        $this->actingAs($user)->get($unsigned)->assertForbidden();

        $signed = URL::temporarySignedRoute('patients.consents.document', now()->addMinutes(30), ['patient' => $patient->id, 'consent' => $consent->id]);
        $response = $this->actingAs($user)->get($signed)->assertOk();
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $this->assertTrue(AuditLog::where('event', 'downloaded')->where('auditable_type', 'patient_consent')->exists());

        $this->travel(31)->minutes();
        $this->actingAs($user)->get($signed)->assertForbidden();
    }

    public function test_signed_url_requires_login(): void
    {
        $patient = Patient::factory()->create();
        $this->register($patient, ['document' => UploadedFile::fake()->image('firma.png')]);
        $consent = PatientConsent::firstOrFail();
        auth()->logout();

        $signed = URL::temporarySignedRoute('patients.consents.document', now()->addMinutes(30), ['patient' => $patient->id, 'consent' => $consent->id]);
        $this->get($signed)->assertRedirect(route('login'));
    }

    public function test_document_of_another_patient_is_not_served(): void
    {
        $patient = Patient::factory()->create();
        $other = Patient::factory()->create();
        $this->register($patient, ['document' => UploadedFile::fake()->image('firma.png')]);
        $consent = PatientConsent::firstOrFail();

        $signed = URL::temporarySignedRoute('patients.consents.document', now()->addMinutes(30), ['patient' => $other->id, 'consent' => $consent->id]);
        $this->actingAs(User::factory()->create())->get($signed)->assertNotFound();
    }

    public function test_document_can_be_attached_later(): void
    {
        $patient = Patient::factory()->withConsent()->create();
        $consent = $patient->consents()->first();

        $this->actingAs(User::factory()->create())
            ->post(route('patients.consents.attach', [$patient, $consent]), ['document' => UploadedFile::fake()->create('scan.pdf', 100, 'application/pdf')])
            ->assertSessionHas('success');

        $this->assertNotNull($consent->fresh()->document_path);
        Storage::disk('clinic')->assertExists($consent->fresh()->document_path);
    }

    public function test_consent_page_and_printable_form_render(): void
    {
        $patient = Patient::factory()->minor()->create();
        $user = User::factory()->recepcion()->create();

        $this->actingAs($user)->get(route('patients.consents.index', $patient))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('patients/consent')
                ->where('currentTemplate.version', '1.0')
                ->where('signerDefaults.guardian.name', $patient->guardian_name));

        $this->actingAs($user)->get(route('patients.consents.print', $patient))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('patients/consent-print')
                ->where('patient.is_minor', true)
                ->where('template.body', fn (string $body) => str_contains($body, '[en trámite]')));
    }
}
