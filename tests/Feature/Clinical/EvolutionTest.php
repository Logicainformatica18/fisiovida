<?php

namespace Tests\Feature\Clinical;

use App\Models\Assessment;
use App\Models\AuditLog;
use App\Models\ClinicalRecord;
use App\Models\ClinicalRevision;
use App\Models\ProgressNote;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class EvolutionTest extends TestCase
{
    use RefreshDatabase;

    private function record(?User $physio = null): ClinicalRecord
    {
        return ClinicalRecord::factory()->create([
            'physiotherapist_id' => ($physio ?? User::factory()->fisioterapeuta()->create())->id,
            'opened_on' => today()->subDays(30)->toDateString(),
        ]);
    }

    private function note(array $overrides = []): array
    {
        return ['noted_on' => today()->toDateString(), 'pain_score' => 4, 'subjective' => 'Menos dolor', 'objective' => '', 'assessment' => '', 'plan' => 'Seguir', ...$overrides];
    }

    public function test_reception_cannot_access_evolution(): void
    {
        $record = $this->record();
        $note = ProgressNote::factory()->create(['clinical_record_id' => $record->id]);
        $reception = User::factory()->recepcion()->create();

        $this->actingAs($reception)->get(route('patients.evolution.index', $record->patient))->assertForbidden();
        $this->actingAs($reception)->post(route('patients.evolution.notes.store', [$record->patient, $record]), $this->note())->assertForbidden();
        $this->actingAs($reception)->put(route('patients.evolution.notes.update', [$record->patient, $record, $note]), $this->note())->assertForbidden();
        $this->actingAs($reception)->getJson(route('patients.history.revisions', [$record->patient, 'nota', $note->id]))->assertForbidden();
    }

    public function test_physio_writes_an_encrypted_soap_note(): void
    {
        $physio = User::factory()->fisioterapeuta()->create();
        $record = $this->record();

        $this->actingAs($physio)->post(route('patients.evolution.notes.store', [$record->patient, $record]), $this->note(['subjective' => 'Nota confidencial']))
            ->assertRedirect(route('patients.evolution.index', [$record->patient, 'episodio' => $record->id]));

        $note = ProgressNote::sole();
        $this->assertSame($physio->id, $note->author_id);
        $this->assertSame($record->patient_id, $note->patient_id);
        $this->assertStringNotContainsString('confidencial', DB::table('progress_notes')->value('subjective'));
    }

    public function test_note_needs_some_content_and_valid_date(): void
    {
        $physio = User::factory()->fisioterapeuta()->create();
        $record = $this->record($physio);
        $url = route('patients.evolution.notes.store', [$record->patient, $record]);

        $this->actingAs($physio)->post($url, $this->note(['subjective' => '', 'plan' => '']))->assertSessionHasErrors('subjective');
        $this->actingAs($physio)->post($url, $this->note(['noted_on' => today()->subDays(40)->toDateString()]))->assertSessionHasErrors('noted_on');
        $this->actingAs($physio)->post($url, $this->note(['pain_score' => 12]))->assertSessionHasErrors('pain_score');
    }

    public function test_author_edits_with_revision_and_closed_episode_is_read_only(): void
    {
        $author = User::factory()->fisioterapeuta()->create();
        $record = $this->record();
        $note = ProgressNote::factory()->create(['clinical_record_id' => $record->id, 'author_id' => $author->id, 'subjective' => 'Antes']);
        $url = route('patients.evolution.notes.update', [$record->patient, $record, $note]);

        $this->actingAs(User::factory()->fisioterapeuta()->create())->put($url, $this->note())->assertForbidden();
        $this->actingAs($author)->put($url, $this->note(['subjective' => 'Después']))->assertSessionHasNoErrors();
        $this->assertSame('Después', $note->fresh()->subjective);
        $this->assertSame('Antes', ClinicalRevision::where('field', 'subjective')->sole()->old_value);

        $record->forceFill(['status' => 'alta', 'closed_on' => today()->toDateString()])->save();
        $this->actingAs($author)->put($url, $this->note())->assertForbidden();
        $this->actingAs($author)->post(route('patients.evolution.notes.store', [$record->patient, $record]), $this->note())->assertForbidden();
    }

    public function test_only_admin_deletes_notes(): void
    {
        $record = $this->record();
        $note = ProgressNote::factory()->create(['clinical_record_id' => $record->id]);
        $url = route('patients.evolution.notes.destroy', [$record->patient, $record, $note]);

        $this->actingAs($note->author)->delete($url, ['reason' => 'x'])->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->delete($url, ['reason' => 'Duplicada'])->assertRedirect();
        $this->assertSoftDeleted($note);
    }

    public function test_evolution_page_builds_series_and_comparison(): void
    {
        $record = $this->record();
        Assessment::factory()->withMeasurements(flexion: 90, grade: 3)->create([
            'clinical_record_id' => $record->id, 'assessed_on' => today()->subDays(30)->toDateString(), 'pain_score' => 8,
        ]);
        Assessment::factory()->reassessment()->withMeasurements(flexion: 125, grade: 4)->create([
            'clinical_record_id' => $record->id, 'assessed_on' => today()->subDays(2)->toDateString(), 'pain_score' => 3,
        ]);
        ProgressNote::factory()->create(['clinical_record_id' => $record->id, 'noted_on' => today()->subDays(15)->toDateString(), 'pain_score' => 5]);

        $this->actingAs(User::factory()->fisioterapeuta()->create())
            ->get(route('patients.evolution.index', [$record->patient, 'episodio' => $record->id]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('patients/evolution')
                ->where('episode.id', $record->id)
                ->has('data.pain', 3)
                ->where('data.pain.1.source', 'Nota SOAP')
                ->where('data.pain.1.value', 5)
                ->where('data.rom.0.key', 'rodilla|extension|activo')
                ->where('data.rom.1.points.1.derecho', 125)
                ->where('data.rom.1.normal', [0, 135])
                ->where('data.rom.1.sides', ['derecho'])
                ->where('data.comparison.pain.initial', 8)
                ->where('data.comparison.pain.last', 3)
                ->where('data.comparison.rom.1.initial', 90)
                ->where('data.comparison.rom.1.last', 125)
                ->where('data.comparison.strength.0.last', 4)
                ->has('notes', 1)
                ->etc());

        $this->assertTrue(AuditLog::where('event', 'viewed')->where('meta->section', 'evolucion')->exists());
    }

    public function test_page_without_episodes_renders_empty_state(): void
    {
        $record = $this->record();
        $patient = $record->patient;
        $record->delete();

        $this->actingAs(User::factory()->admin()->create())->get(route('patients.evolution.index', $patient))
            ->assertInertia(fn (Assert $page) => $page->where('episode', null)->where('data', null));
    }
}
