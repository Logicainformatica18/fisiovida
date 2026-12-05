<?php

namespace Tests\Feature\Clinical;

use App\Models\Assessment;
use App\Models\ClinicalRecord;
use App\Models\ClinicalRevision;
use App\Models\Patient;
use App\Models\PatientBackground;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ClinicalRevisionTest extends TestCase
{
    use RefreshDatabase;

    public function test_editing_clinical_text_keeps_the_encrypted_previous_value(): void
    {
        $owner = User::factory()->fisioterapeuta()->create();
        $record = ClinicalRecord::factory()->create(['physiotherapist_id' => $owner->id, 'chief_complaint' => 'Motivo original confidencial']);

        $this->actingAs($owner)->put(route('patients.history.records.update', [$record->patient, $record]), [
            'opened_on' => $record->opened_on->toDateString(),
            'chief_complaint' => 'Motivo corregido',
            'physio_diagnosis' => $record->physio_diagnosis,
            'medical_diagnosis' => $record->medical_diagnosis,
            'treatment_goals' => $record->treatment_goals,
            'treatment_plan' => $record->treatment_plan,
            'referring_doctor' => $record->referring_doctor,
        ])->assertSessionHasNoErrors();

        $revision = ClinicalRevision::sole();
        $this->assertSame('chief_complaint', $revision->field);
        $this->assertSame('Motivo original confidencial', $revision->old_value);
        $this->assertSame($owner->id, $revision->changed_by);

        $raw = DB::table('clinical_revisions')->value('old_value');
        $this->assertStringNotContainsString('confidencial', $raw);
    }

    public function test_saving_without_changes_creates_no_revision(): void
    {
        $record = ClinicalRecord::factory()->create();
        $record->chief_complaint = $record->chief_complaint;
        $record->save();

        $this->assertSame(0, ClinicalRevision::count());
    }

    public function test_editing_measurements_keeps_an_encrypted_snapshot(): void
    {
        $author = User::factory()->fisioterapeuta()->create();
        $record = ClinicalRecord::factory()->create(['physiotherapist_id' => $author->id, 'opened_on' => today()->subDays(3)->toDateString()]);
        $assessment = Assessment::factory()->withMeasurements(flexion: 100, grade: 3)->create([
            'clinical_record_id' => $record->id, 'assessed_by' => $author->id, 'assessed_on' => today()->toDateString(), 'pain_score' => 6,
            'pain_location' => 'Rodilla', 'special_tests' => null, 'observations' => null,
        ]);

        $this->actingAs($author)->put(route('patients.history.assessments.update', [$record->patient, $record, $assessment]), [
            'type' => 'inicial',
            'assessed_on' => today()->toDateString(),
            'pain_score' => 6,
            'pain_location' => 'Rodilla',
            'rom' => [['joint' => 'rodilla', 'movement' => 'flexion', 'side' => 'derecho', 'mode' => 'activo', 'degrees' => 120]],
            'strength' => [
                ['muscle_group' => 'cuadriceps', 'side' => 'derecho', 'grade' => 3],
                ['muscle_group' => 'isquiotibiales', 'side' => 'derecho', 'grade' => 4],
            ],
        ])->assertSessionHasNoErrors();

        $revisions = ClinicalRevision::all();
        $this->assertSame(['rom_measurements'], $revisions->pluck('field')->all());
        $old = json_decode($revisions[0]->old_value, true);
        $this->assertSame(100, $old[0]['degrees']);
        $this->assertCount(2, $old);
        $this->assertSame(120, $assessment->romMeasurements()->sole()->degrees);
        $this->assertStringNotContainsString('rodilla', DB::table('clinical_revisions')->value('old_value'));
    }

    public function test_revisions_are_visible_to_admin_and_author_only(): void
    {
        $owner = User::factory()->fisioterapeuta()->create();
        $record = ClinicalRecord::factory()->create(['physiotherapist_id' => $owner->id]);
        $record->recordRevision('chief_complaint', 'Antes');
        $url = route('patients.history.revisions', [$record->patient, 'episodio', $record->id]);

        $this->actingAs(User::factory()->fisioterapeuta()->create())->getJson($url)->assertForbidden();
        $this->actingAs($owner)->getJson($url)->assertOk()->assertJsonPath('revisions.0.old_value', 'Antes')
            ->assertJsonPath('revisions.0.field', 'Motivo de consulta')
            ->assertHeader('Cache-Control', 'no-store, private');
        $this->actingAs(User::factory()->admin()->create())->getJson($url)->assertOk();

        // De otro paciente: 404.
        $this->actingAs(User::factory()->admin()->create())
            ->getJson(route('patients.history.revisions', [Patient::factory()->create(), 'episodio', $record->id]))
            ->assertNotFound();
    }

    public function test_any_physio_edits_background_and_history_is_kept(): void
    {
        $patient = Patient::factory()->create();
        $first = User::factory()->fisioterapeuta()->create();
        $second = User::factory()->fisioterapeuta()->create();
        $url = route('patients.history.background.update', $patient);

        $this->actingAs($first)->put($url, ['allergies' => 'Penicilina'])->assertSessionHasNoErrors();
        $this->actingAs($second)->put($url, ['allergies' => 'Penicilina y AINEs', 'current_medication' => 'Ninguna'])->assertSessionHasNoErrors();

        $background = PatientBackground::sole();
        $this->assertSame('Penicilina y AINEs', $background->allergies);
        $this->assertSame($first->id, $background->created_by);
        $this->assertSame(['allergies', 'current_medication'], $background->revisions()->pluck('field')->sort()->values()->all());

        $revUrl = route('patients.history.revisions', [$patient, 'antecedentes', $background->id]);
        $this->actingAs($first)->getJson($revUrl)->assertOk();
        $this->actingAs($second)->getJson($revUrl)->assertForbidden();
    }
}
