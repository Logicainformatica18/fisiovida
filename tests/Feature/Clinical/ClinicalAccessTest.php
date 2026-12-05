<?php

namespace Tests\Feature\Clinical;

use App\Models\Assessment;
use App\Models\ClinicalRecord;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/** Recepción no ve nada clínico: 403 en todas las rutas, también por URL directa. */
class ClinicalAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_reception_gets_403_on_every_clinical_route(): void
    {
        $assessment = Assessment::factory()->withMeasurements()->create();
        $record = $assessment->clinicalRecord;
        $patient = $record->patient;
        $reception = User::factory()->recepcion()->create();

        $this->actingAs($reception);

        $gets = [
            route('patients.history.index', $patient),
            route('patients.history.print', $patient),
            route('patients.history.records.create', $patient),
            route('patients.history.records.show', [$patient, $record]),
            route('patients.history.records.edit', [$patient, $record]),
            route('patients.history.assessments.create', [$patient, $record]),
            route('patients.history.assessments.show', [$patient, $record, $assessment]),
            route('patients.history.assessments.edit', [$patient, $record, $assessment]),
            route('patients.history.revisions', [$patient, 'episodio', $record->id]),
        ];
        foreach ($gets as $url) {
            $this->get($url)->assertForbidden();
        }

        $this->put(route('patients.history.background.update', $patient), ['allergies' => 'x'])->assertForbidden();
        $this->post(route('patients.history.records.store', $patient), ['chief_complaint' => 'x'])->assertForbidden();
        $this->put(route('patients.history.records.update', [$patient, $record]), ['chief_complaint' => 'x'])->assertForbidden();
        $this->post(route('patients.history.records.close', [$patient, $record]), [])->assertForbidden();
        $this->delete(route('patients.history.records.destroy', [$patient, $record]), ['reason' => 'x'])->assertForbidden();
        $this->post(route('patients.history.assessments.store', [$patient, $record]), [])->assertForbidden();
        $this->put(route('patients.history.assessments.update', [$patient, $record, $assessment]), [])->assertForbidden();
    }

    public function test_patient_tab_list_is_hidden_for_reception_and_shown_to_clinicians(): void
    {
        $patient = Patient::factory()->create();

        $this->actingAs(User::factory()->recepcion()->create())->get(route('patients.show', $patient))
            ->assertInertia(fn (Assert $page) => $page->where('auth.can.viewClinical', false));

        $this->actingAs(User::factory()->fisioterapeuta()->create())->get(route('patients.history.index', $patient))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('patients/history/index')->where('auth.can.viewClinical', true));
    }

    public function test_any_physio_and_admin_can_view_every_history(): void
    {
        $record = ClinicalRecord::factory()->create();

        foreach ([User::factory()->fisioterapeuta()->create(), User::factory()->admin()->create()] as $user) {
            $this->actingAs($user)->get(route('patients.history.records.show', [$record->patient, $record]))
                ->assertOk()
                ->assertInertia(fn (Assert $page) => $page->component('patients/history/record-show')
                    ->where('record.chief_complaint', $record->chief_complaint));
        }
    }

    public function test_records_are_scoped_to_their_patient(): void
    {
        $record = ClinicalRecord::factory()->create();
        $other = Patient::factory()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('patients.history.records.show', [$other, $record]))
            ->assertNotFound();
    }
}
