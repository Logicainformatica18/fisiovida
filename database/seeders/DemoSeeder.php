<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\Assessment;
use App\Models\ClinicalRecord;
use App\Models\Patient;
use App\Models\PatientBackground;
use App\Models\ProgressNote;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Datos FICTICIOS para probar en local. Nunca se ejecuta en producción
 * (DatabaseSeeder solo lo llama con APP_ENV=local).
 * Contraseña de todos los usuarios demo: Demo12345678
 */
class DemoSeeder extends Seeder
{
    public const PASSWORD = 'Demo12345678';

    public function run(): void
    {
        $users = [
            ['name' => 'Lucía Paredes (demo)', 'email' => 'fisio1@fisiovida.test', 'role' => Role::Fisioterapeuta, 'agenda_color' => '#0ea5e9'],
            ['name' => 'Diego Ramírez (demo)', 'email' => 'fisio2@fisiovida.test', 'role' => Role::Fisioterapeuta, 'agenda_color' => '#22c55e'],
            ['name' => 'Rosa Quispe (demo)', 'email' => 'recepcion@fisiovida.test', 'role' => Role::Recepcion, 'agenda_color' => null],
        ];

        foreach ($users as $data) {
            $user = User::firstOrNew(['email' => $data['email']]);
            $user->fill($data);
            if (! $user->exists) {
                $user->password = self::PASSWORD;
                $user->email_verified_at = now();
            }
            $user->save();
        }

        $this->command?->info('Usuarios demo listos (contraseña: '.self::PASSWORD.').');

        // 30 pacientes ficticios: con y sin consentimiento, algunos menores.
        if (Patient::withTrashed()->count() === 0) {
            Patient::factory()->count(18)->withConsent()->create();
            Patient::factory()->count(3)->withConsent(media: false)->create();
            Patient::factory()->count(4)->minor()->withConsent()->create();
            Patient::factory()->count(4)->create();
            Patient::factory()->minor()->create();

            $this->command?->info('30 pacientes demo creados.');
        }

        $this->seedClinicalHistories();
        $this->seedProgressNotes();
    }

    /** Módulo 8: tres notas SOAP por episodio demo. */
    private function seedProgressNotes(): void
    {
        if (ProgressNote::withTrashed()->exists()) {
            return;
        }

        ClinicalRecord::all()->each(function (ClinicalRecord $record) {
            foreach ([3 => 7, 7 => 6, 10 => 5] as $days => $pain) {
                $date = min($record->opened_on->addDays($days), today());
                ProgressNote::factory()->create([
                    'clinical_record_id' => $record->id,
                    'noted_on' => $date->toDateString(),
                    'pain_score' => $pain,
                ]);
            }
        });

        $this->command?->info('Notas SOAP demo creadas.');
    }

    /** Módulo 3: antecedentes, episodios y evaluaciones para 15 pacientes con consentimiento. */
    private function seedClinicalHistories(): void
    {
        if (ClinicalRecord::withTrashed()->exists()) {
            return;
        }

        $physios = User::where('email', 'like', 'fisio%@fisiovida.test')->get();
        if ($physios->isEmpty()) {
            return;
        }

        Patient::query()->withActiveConsent()->orderBy('id')->limit(15)->get()
            ->each(function (Patient $patient, int $i) use ($physios) {
                PatientBackground::factory()->create(['patient_id' => $patient->id]);

                $physio = $physios[$i % $physios->count()];
                $factory = ClinicalRecord::factory()->state(['patient_id' => $patient->id, 'physiotherapist_id' => $physio->id]);
                $record = ($i % 5 === 4 ? $factory->discharged() : $factory)->create();

                $start = $record->opened_on;
                Assessment::factory()->withMeasurements(flexion: 90, grade: 3)->create([
                    'clinical_record_id' => $record->id, 'assessed_by' => $physio->id, 'assessed_on' => $start->toDateString(), 'pain_score' => 8,
                ]);
                Assessment::factory()->reassessment()->withMeasurements(flexion: 120, grade: 4)->create([
                    'clinical_record_id' => $record->id, 'assessed_by' => $physio->id,
                    'assessed_on' => min($start->addDays(14), today())->toDateString(), 'pain_score' => 4,
                ]);
            });

        $this->command?->info('Historias clínicas demo creadas.');
    }
}
