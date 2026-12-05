<?php

namespace Tests\Feature\Clinical;

use App\Models\Assessment;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ClinicalPrintTest extends TestCase
{
    use RefreshDatabase;

    public function test_printable_history_contains_episodes_and_is_audited(): void
    {
        $assessment = Assessment::factory()->withMeasurements()->create();
        $record = $assessment->clinicalRecord;
        $user = User::factory()->fisioterapeuta()->create();

        $this->actingAs($user)->get(route('patients.history.print', $record->patient))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('patients/history/print')
                ->has('records', 1)
                ->has('records.0.assessments', 1)
                ->where('records.0.chief_complaint', $record->chief_complaint)
                ->has('records.0.assessments.0.rom', 2)
                ->where('printedBy', $user->name));

        $this->assertTrue(AuditLog::where('event', 'printed')->where('auditable_type', 'patient')->where('auditable_id', $record->patient_id)->exists());
    }

    public function test_deleted_episodes_are_not_printed(): void
    {
        $assessment = Assessment::factory()->create();
        $record = $assessment->clinicalRecord;
        $record->delete();

        $this->actingAs(User::factory()->admin()->create())->get(route('patients.history.print', $record->patient))
            ->assertInertia(fn (Assert $page) => $page->has('records', 0));
    }
}
