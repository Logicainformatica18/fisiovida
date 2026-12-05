<?php

namespace Tests\Feature\Clinical;

use App\Enums\ClinicalRecordStatus;
use App\Models\AuditLog;
use App\Models\ClinicalRecord;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ClinicalRecordTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $overrides = []): array
    {
        return [
            'opened_on' => today()->toDateString(),
            'chief_complaint' => 'Dolor lumbar al levantarse',
            'medical_diagnosis' => 'Lumbalgia',
            'referring_doctor' => '',
            'physio_diagnosis' => 'Disfunción lumbar',
            'treatment_goals' => '',
            'treatment_plan' => '',
            ...$overrides,
        ];
    }

    public function test_physio_opens_an_episode_assigned_to_themself(): void
    {
        $physio = User::factory()->fisioterapeuta()->create();
        $other = User::factory()->fisioterapeuta()->create();
        $patient = Patient::factory()->create();

        $this->actingAs($physio)
            ->post(route('patients.history.records.store', $patient), $this->payload(['physiotherapist_id' => $other->id]))
            ->assertSessionHasNoErrors();

        $record = ClinicalRecord::firstOrFail();
        $this->assertSame($physio->id, $record->physiotherapist_id);
        $this->assertSame(ClinicalRecordStatus::Abierta, $record->status);
        $this->assertSame('Dolor lumbar al levantarse', $record->chief_complaint);
    }

    public function test_admin_chooses_the_physiotherapist(): void
    {
        $physio = User::factory()->fisioterapeuta()->create();
        $patient = Patient::factory()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('patients.history.records.store', $patient), $this->payload(['physiotherapist_id' => $physio->id]))
            ->assertSessionHasNoErrors();

        $this->assertSame($physio->id, ClinicalRecord::firstOrFail()->physiotherapist_id);

        $reception = User::factory()->recepcion()->create();
        $this->actingAs(User::factory()->admin()->create())
            ->post(route('patients.history.records.store', $patient), $this->payload(['physiotherapist_id' => $reception->id]))
            ->assertSessionHasErrors('physiotherapist_id');
    }

    public function test_validation_of_episode(): void
    {
        $this->actingAs(User::factory()->fisioterapeuta()->create())
            ->post(route('patients.history.records.store', Patient::factory()->create()), $this->payload([
                'chief_complaint' => '',
                'opened_on' => today()->addDay()->toDateString(),
            ]))
            ->assertSessionHasErrors(['chief_complaint', 'opened_on']);
    }

    public function test_clinical_text_is_encrypted_at_rest(): void
    {
        $record = ClinicalRecord::factory()->create(['chief_complaint' => 'Texto secreto de prueba']);

        $raw = DB::table('clinical_records')->where('id', $record->id)->value('chief_complaint');
        $this->assertStringNotContainsString('Texto secreto', $raw);
        $this->assertSame('Texto secreto de prueba', $record->fresh()->chief_complaint);
    }

    public function test_several_open_episodes_are_allowed(): void
    {
        $patient = Patient::factory()->create();
        $physio = User::factory()->fisioterapeuta()->create();

        $this->actingAs($physio)->post(route('patients.history.records.store', $patient), $this->payload());
        $this->actingAs($physio)->post(route('patients.history.records.store', $patient), $this->payload(['chief_complaint' => 'Hombro']));

        $this->assertSame(2, $patient->clinicalRecords()->where('status', 'abierta')->count());
    }

    public function test_physio_edits_only_own_episode_and_admin_edits_all(): void
    {
        $owner = User::factory()->fisioterapeuta()->create();
        $record = ClinicalRecord::factory()->create(['physiotherapist_id' => $owner->id]);
        $patient = $record->patient;

        $this->actingAs(User::factory()->fisioterapeuta()->create())
            ->put(route('patients.history.records.update', [$patient, $record]), $this->payload())
            ->assertForbidden();

        $this->actingAs($owner)
            ->put(route('patients.history.records.update', [$patient, $record]), $this->payload(['chief_complaint' => 'Por el dueño']))
            ->assertRedirect();
        $this->assertSame('Por el dueño', $record->fresh()->chief_complaint);

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)
            ->put(route('patients.history.records.update', [$patient, $record]), $this->payload(['chief_complaint' => 'Por el admin', 'physiotherapist_id' => $owner->id]))
            ->assertRedirect();
        $this->assertSame('Por el admin', $record->fresh()->chief_complaint);
    }

    public function test_close_makes_it_read_only_and_only_admin_reopens(): void
    {
        $owner = User::factory()->fisioterapeuta()->create();
        $record = ClinicalRecord::factory()->create(['physiotherapist_id' => $owner->id, 'opened_on' => today()->subDays(20)->toDateString()]);
        $patient = $record->patient;

        $this->actingAs($owner)->post(route('patients.history.records.close', [$patient, $record]), [
            'status' => 'alta', 'closed_on' => today()->toDateString(), 'discharge_notes' => 'Objetivos cumplidos',
        ])->assertSessionHasNoErrors();

        $record->refresh();
        $this->assertSame(ClinicalRecordStatus::Alta, $record->status);
        $this->assertSame('Objetivos cumplidos', $record->discharge_notes);

        $this->actingAs($owner)->put(route('patients.history.records.update', [$patient, $record]), $this->payload())->assertForbidden();
        $this->actingAs($owner)->get(route('patients.history.assessments.create', [$patient, $record]))->assertForbidden();
        $this->actingAs($owner)->post(route('patients.history.records.reopen', [$patient, $record]))->assertForbidden();

        $this->actingAs(User::factory()->admin()->create())->post(route('patients.history.records.reopen', [$patient, $record]))->assertRedirect();
        $this->assertSame(ClinicalRecordStatus::Abierta, $record->fresh()->status);
        $this->assertNull($record->fresh()->closed_on);
    }

    public function test_close_date_cannot_be_before_opening(): void
    {
        $record = ClinicalRecord::factory()->create(['opened_on' => today()->subDays(5)->toDateString()]);
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('patients.history.records.close', [$record->patient, $record]), [
            'status' => 'abandono', 'closed_on' => today()->subDays(6)->toDateString(),
        ])->assertSessionHasErrors('closed_on');
    }

    public function test_only_admin_deletes_with_reason(): void
    {
        $owner = User::factory()->fisioterapeuta()->create();
        $record = ClinicalRecord::factory()->create(['physiotherapist_id' => $owner->id]);
        $patient = $record->patient;

        $this->actingAs($owner)->delete(route('patients.history.records.destroy', [$patient, $record]), ['reason' => 'Error'])->assertForbidden();

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->delete(route('patients.history.records.destroy', [$patient, $record]), ['reason' => ''])->assertSessionHasErrors('reason');
        $this->actingAs($admin)->delete(route('patients.history.records.destroy', [$patient, $record]), ['reason' => 'Paciente equivocado'])
            ->assertRedirect(route('patients.history.index', $patient));

        $trashed = ClinicalRecord::withTrashed()->find($record->id);
        $this->assertTrue($trashed->trashed());
        $this->assertSame($admin->id, $trashed->deleted_by);
        $this->assertSame('Paciente equivocado', $trashed->deletion_reason);
    }

    public function test_opening_the_history_and_an_episode_is_audited_without_values(): void
    {
        $record = ClinicalRecord::factory()->create(['chief_complaint' => 'Valor que no debe salir']);
        $user = User::factory()->fisioterapeuta()->create();

        $this->actingAs($user)->get(route('patients.history.index', $record->patient))->assertOk();
        $this->actingAs($user)->get(route('patients.history.records.show', [$record->patient, $record]))->assertOk();

        $this->assertTrue(AuditLog::where('event', 'viewed')->where('auditable_type', 'patient')->where('auditable_id', $record->patient_id)->exists());
        $this->assertTrue(AuditLog::where('event', 'viewed')->where('auditable_type', 'clinical_record')->where('auditable_id', $record->id)->exists());

        foreach (AuditLog::all() as $log) {
            $this->assertStringNotContainsString('Valor que no debe salir', json_encode($log->toArray()));
        }
    }

    public function test_history_index_lists_episodes_and_background(): void
    {
        $record = ClinicalRecord::factory()->create();
        $record->patient->background()->create(['allergies' => 'Penicilina']);

        $this->actingAs(User::factory()->fisioterapeuta()->create())
            ->get(route('patients.history.index', $record->patient))
            ->assertInertia(fn (Assert $page) => $page
                ->has('records', 1)
                ->where('background.allergies', 'Penicilina')
                ->where('can.createRecord', true));
    }
}
