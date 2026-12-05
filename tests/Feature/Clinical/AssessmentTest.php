<?php

namespace Tests\Feature\Clinical;

use App\Models\Assessment;
use App\Models\ClinicalRecord;
use App\Models\User;
use App\Support\ClinicalCatalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AssessmentTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $overrides = []): array
    {
        return [
            'type' => 'inicial',
            'assessed_on' => today()->toDateString(),
            'pain_score' => 7,
            'pain_location' => 'Rodilla derecha, cara anterior',
            'special_tests' => 'Clarke positivo',
            'observations' => '',
            'rom' => [
                ['joint' => 'rodilla', 'movement' => 'flexion', 'side' => 'derecho', 'mode' => 'activo', 'degrees' => 95],
                ['joint' => 'columna_lumbar', 'movement' => 'flexion', 'side' => 'no_aplica', 'mode' => 'activo', 'degrees' => 60],
            ],
            'strength' => [
                ['muscle_group' => 'cuadriceps', 'side' => 'derecho', 'grade' => 3],
                ['muscle_group' => 'flexores_tronco', 'side' => 'no_aplica', 'grade' => 4],
            ],
            ...$overrides,
        ];
    }

    private function openRecord(?User $physio = null): ClinicalRecord
    {
        return ClinicalRecord::factory()->create([
            'physiotherapist_id' => ($physio ?? User::factory()->fisioterapeuta()->create())->id,
            'opened_on' => today()->subDays(10)->toDateString(),
        ]);
    }

    public function test_physio_registers_an_assessment_with_measurements(): void
    {
        $physio = User::factory()->fisioterapeuta()->create();
        $record = $this->openRecord($physio);

        $this->actingAs($physio)
            ->post(route('patients.history.assessments.store', [$record->patient, $record]), $this->payload())
            ->assertSessionHasNoErrors();

        $assessment = Assessment::with(['romMeasurements', 'strengthMeasurements'])->firstOrFail();
        $this->assertSame($physio->id, $assessment->assessed_by);
        $this->assertSame(7, $assessment->pain_score);
        $this->assertCount(2, $assessment->romMeasurements);
        $this->assertCount(2, $assessment->strengthMeasurements);
        $this->assertSame(95, $assessment->romMeasurements[0]->degrees);
    }

    public function test_another_physio_can_add_an_assessment_to_an_open_episode(): void
    {
        $record = $this->openRecord();
        $substitute = User::factory()->fisioterapeuta()->create();

        $this->actingAs($substitute)
            ->post(route('patients.history.assessments.store', [$record->patient, $record]), $this->payload())
            ->assertSessionHasNoErrors();

        $this->assertSame($substitute->id, Assessment::firstOrFail()->assessed_by);
    }

    public function test_only_one_initial_assessment_per_episode(): void
    {
        $physio = User::factory()->fisioterapeuta()->create();
        $record = $this->openRecord($physio);
        $url = route('patients.history.assessments.store', [$record->patient, $record]);

        $this->actingAs($physio)->post($url, $this->payload())->assertSessionHasNoErrors();
        $this->actingAs($physio)->post($url, $this->payload())->assertSessionHasErrors('type');
        $this->actingAs($physio)->post($url, $this->payload(['type' => 'reevaluacion']))->assertSessionHasNoErrors();
    }

    public function test_numeric_limits_are_validated(): void
    {
        $physio = User::factory()->fisioterapeuta()->create();
        $record = $this->openRecord($physio);

        $this->actingAs($physio)->post(route('patients.history.assessments.store', [$record->patient, $record]), $this->payload([
            'pain_score' => 11,
            'rom' => [['joint' => 'rodilla', 'movement' => 'flexion', 'side' => 'derecho', 'mode' => 'activo', 'degrees' => 250]],
            'strength' => [['muscle_group' => 'cuadriceps', 'side' => 'derecho', 'grade' => 6]],
        ]))->assertSessionHasErrors(['pain_score', 'rom.0.degrees', 'strength.0.grade']);
    }

    public function test_daniels_grade_must_be_an_integer(): void
    {
        $physio = User::factory()->fisioterapeuta()->create();
        $record = $this->openRecord($physio);

        $this->actingAs($physio)->post(route('patients.history.assessments.store', [$record->patient, $record]), $this->payload([
            'strength' => [['muscle_group' => 'cuadriceps', 'side' => 'derecho', 'grade' => '4+']],
        ]))->assertSessionHasErrors('strength.0.grade');
    }

    public function test_catalog_keys_and_sides_are_validated(): void
    {
        $physio = User::factory()->fisioterapeuta()->create();
        $record = $this->openRecord($physio);

        $this->actingAs($physio)->post(route('patients.history.assessments.store', [$record->patient, $record]), $this->payload([
            'rom' => [
                ['joint' => 'rodilla', 'movement' => 'abduccion', 'side' => 'derecho', 'mode' => 'activo', 'degrees' => 10],
            ],
            'strength' => [['muscle_group' => 'otro_musculo', 'side' => 'derecho', 'grade' => 3]],
        ]))->assertSessionHasErrors(['strength.0.muscle_group']);

        $this->actingAs($physio)->post(route('patients.history.assessments.store', [$record->patient, $record]), $this->payload([
            'rom' => [
                ['joint' => 'rodilla', 'movement' => 'abduccion', 'side' => 'derecho', 'mode' => 'activo', 'degrees' => 10],
                ['joint' => 'rodilla', 'movement' => 'flexion', 'side' => 'no_aplica', 'mode' => 'activo', 'degrees' => 10],
                ['joint' => 'columna_lumbar', 'movement' => 'flexion', 'side' => 'derecho', 'mode' => 'activo', 'degrees' => 10],
            ],
            'strength' => [
                ['muscle_group' => 'cuadriceps', 'side' => 'izquierdo', 'grade' => 3],
                ['muscle_group' => 'cuadriceps', 'side' => 'izquierdo', 'grade' => 4],
            ],
        ]))->assertSessionHasErrors(['rom.0.movement', 'rom.1.side', 'rom.2.side', 'strength.1.muscle_group']);
    }

    public function test_assessment_date_must_be_within_episode(): void
    {
        $physio = User::factory()->fisioterapeuta()->create();
        $record = $this->openRecord($physio);

        $this->actingAs($physio)->post(route('patients.history.assessments.store', [$record->patient, $record]), $this->payload([
            'assessed_on' => today()->subDays(30)->toDateString(),
        ]))->assertSessionHasErrors('assessed_on');
    }

    public function test_physio_edits_only_own_assessment(): void
    {
        $author = User::factory()->fisioterapeuta()->create();
        $record = $this->openRecord($author);
        $assessment = Assessment::factory()->withMeasurements()->create(['clinical_record_id' => $record->id, 'assessed_by' => $author->id, 'assessed_on' => today()->toDateString()]);
        $url = route('patients.history.assessments.update', [$record->patient, $record, $assessment]);

        $this->actingAs(User::factory()->fisioterapeuta()->create())->put($url, $this->payload())->assertForbidden();
        $this->actingAs($author)->put($url, $this->payload(['pain_score' => 3]))->assertSessionHasNoErrors();
        $this->assertSame(3, $assessment->fresh()->pain_score);
        $this->actingAs(User::factory()->admin()->create())->put($url, $this->payload(['pain_score' => 2]))->assertSessionHasNoErrors();
        $this->assertSame(2, $assessment->fresh()->pain_score);
    }

    public function test_show_flags_out_of_range_values(): void
    {
        $record = $this->openRecord();
        $assessment = Assessment::factory()->withMeasurements(flexion: 90)->create(['clinical_record_id' => $record->id]);

        $this->actingAs(User::factory()->fisioterapeuta()->create())
            ->get(route('patients.history.assessments.show', [$record->patient, $record, $assessment]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('patients/history/assessment-show')
                ->where('assessment.rom.0.flag', 'limitado')
                ->where('assessment.rom.0.normal', [0, 135])
                ->where('assessment.can.update', false));
    }

    public function test_rom_flag_rules(): void
    {
        $this->assertNull(ClinicalCatalog::romFlag('rodilla', 'flexion', 130));
        $this->assertSame('limitado', ClinicalCatalog::romFlag('rodilla', 'flexion', 110));
        $this->assertSame('aumentado', ClinicalCatalog::romFlag('rodilla', 'extension', 10));
        $this->assertNull(ClinicalCatalog::romFlag('rodilla', 'extension', -4));
    }

    public function test_only_admin_deletes_an_assessment(): void
    {
        $author = User::factory()->fisioterapeuta()->create();
        $record = $this->openRecord($author);
        $assessment = Assessment::factory()->create(['clinical_record_id' => $record->id, 'assessed_by' => $author->id]);
        $url = route('patients.history.assessments.destroy', [$record->patient, $record, $assessment]);

        $this->actingAs($author)->delete($url, ['reason' => 'x'])->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->delete($url, ['reason' => 'Duplicada'])->assertRedirect();
        $this->assertSoftDeleted($assessment);
    }
}
