<?php

namespace Tests\Feature\Patients;

use App\Models\AuditLog;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PatientManagementTest extends TestCase
{
    use RefreshDatabase;

    public static function allRoles(): array
    {
        return ['admin' => ['admin'], 'fisioterapeuta' => ['fisioterapeuta'], 'recepcion' => ['recepcion']];
    }

    private function payload(array $overrides = []): array
    {
        return [
            'first_name' => 'María Elena',
            'last_name' => 'Quispe Rojas',
            'document_type' => 'dni',
            'document_number' => '45678912',
            'birth_date' => now()->subYears(35)->toDateString(),
            'sex' => 'F',
            'phone' => '987 654 321',
            'email' => 'Maria@Ejemplo.pe',
            'district' => 'Miraflores',
            'referral_source' => 'recomendacion',
            'notes' => 'Lesión de rodilla jugando fútbol.',
            ...$overrides,
        ];
    }

    #[DataProvider('allRoles')]
    public function test_every_role_can_register_and_edit_patients(string $role): void
    {
        $user = User::factory()->{$role}()->create();

        $response = $this->actingAs($user)->post(route('patients.store'), $this->payload());

        $patient = Patient::firstOrFail();
        $response->assertRedirect(route('patients.consents.index', $patient));
        $this->assertSame('HC-'.str_pad((string) $patient->id, 6, '0', STR_PAD_LEFT), $patient->code);
        $this->assertSame('maria@ejemplo.pe', $patient->email);
        $this->assertSame($user->id, $patient->created_by);

        $this->actingAs($user)
            ->put(route('patients.update', $patient), $this->payload(['occupation' => 'Docente']))
            ->assertRedirect(route('patients.show', $patient));

        $this->assertSame('Docente', $patient->fresh()->occupation);
    }

    public function test_notes_are_encrypted_at_rest(): void
    {
        $this->actingAs(User::factory()->create())->post(route('patients.store'), $this->payload());

        $raw = DB::table('patients')->value('notes');
        $this->assertNotSame('Lesión de rodilla jugando fútbol.', $raw);
        $this->assertStringNotContainsString('rodilla', $raw);
        $this->assertSame('Lesión de rodilla jugando fútbol.', Patient::first()->notes);
    }

    public function test_viewing_the_patient_file_is_audited_without_personal_data(): void
    {
        $user = User::factory()->fisioterapeuta()->create();
        $patient = Patient::factory()->create(['first_name' => 'Rosaura']);

        $this->actingAs($user)
            ->get(route('patients.show', $patient))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('patients/show')
                ->where('patient.code', $patient->code)
                ->where('details.first_name', 'Rosaura'));

        $log = AuditLog::where('event', 'viewed')->where('auditable_type', 'patient')->firstOrFail();
        $this->assertSame($user->id, $log->user_id);
        $this->assertStringNotContainsString('Rosaura', json_encode(AuditLog::all()->toArray()));
    }

    public function test_list_can_be_searched_and_filtered(): void
    {
        $user = User::factory()->recepcion()->create();
        Patient::factory()->create(['first_name' => 'Ana', 'last_name' => 'Torres Vega', 'document_number' => '11111111']);
        Patient::factory()->create(['first_name' => 'Luis', 'last_name' => 'Mendoza', 'document_number' => '22222222', 'phone' => '999111222']);
        Patient::factory()->minor()->create(['first_name' => 'Camila', 'last_name' => 'Torres']);
        Patient::factory()->withConsent()->create(['first_name' => 'Pedro', 'last_name' => 'Salas']);

        $names = fn (array $query) => collect(
            $this->actingAs($user)->get(route('patients.index', $query))->viewData('page')['props']['patients']['data']
        )->pluck('full_name')->sort()->values()->all();

        $this->assertSame(['Ana Torres Vega', 'Camila Torres'], $names(['search' => 'torres']));
        $this->assertSame(['Ana Torres Vega'], $names(['search' => 'ana torres']));
        $this->assertSame(['Luis Mendoza'], $names(['search' => '22222222']));
        $this->assertSame(['Luis Mendoza'], $names(['search' => '999111']));
        $this->assertSame(['Camila Torres'], $names(['age' => 'minor']));
        $this->assertSame(['Pedro Salas'], $names(['consent' => 'active']));
        $this->assertCount(3, $names(['consent' => 'missing']));
    }

    public function test_search_by_history_code(): void
    {
        $patient = Patient::factory()->create();
        Patient::factory()->count(2)->create();

        $this->actingAs(User::factory()->create())
            ->get(route('patients.index', ['search' => $patient->code]))
            ->assertInertia(fn (Assert $page) => $page->has('patients.data', 1)->where('patients.data.0.id', $patient->id));
    }

    public function test_only_admin_can_delete_and_restore(): void
    {
        $patient = Patient::factory()->create();

        foreach (['fisioterapeuta', 'recepcion'] as $role) {
            $user = User::factory()->{$role}()->create();
            $this->actingAs($user)->delete(route('patients.destroy', $patient))->assertForbidden();
        }
        $this->assertNotSoftDeleted($patient);

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->delete(route('patients.destroy', $patient))->assertRedirect(route('patients.index'));
        $this->assertSoftDeleted($patient);

        $this->actingAs(User::factory()->recepcion()->create())->patch(route('patients.restore', $patient))->assertForbidden();
        $this->actingAs($admin)->patch(route('patients.restore', $patient))->assertRedirect(route('patients.show', $patient));
        $this->assertNotSoftDeleted($patient);
    }

    public function test_deleted_patients_are_hidden_and_only_admin_can_list_them(): void
    {
        Patient::factory()->create();
        Patient::factory()->create()->delete();

        $this->actingAs(User::factory()->recepcion()->create())
            ->get(route('patients.index', ['trashed' => 'only']))
            ->assertInertia(fn (Assert $page) => $page->has('patients.data', 1)->where('canViewTrashed', false));

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('patients.index', ['trashed' => 'only']))
            ->assertInertia(fn (Assert $page) => $page->has('patients.data', 1)->where('patients.data.0.deleted_at', fn ($v) => $v !== null));
    }

    public function test_guests_cannot_access_patients(): void
    {
        $patient = Patient::factory()->create();

        $this->get(route('patients.index'))->assertRedirect(route('login'));
        $this->get(route('patients.show', $patient))->assertRedirect(route('login'));
    }
}
