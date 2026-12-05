<?php

namespace Database\Seeders;

use App\Enums\AppointmentStatus;
use App\Enums\Role;
use App\Models\Appointment;
use App\Models\Assessment;
use App\Models\ClinicalRecord;
use App\Models\Discount;
use App\Models\PackagePlan;
use App\Models\Patient;
use App\Models\PatientBackground;
use App\Models\PatientPackage;
use App\Models\Payment;
use App\Models\ProgressNote;
use App\Models\Service;
use App\Models\User;
use App\Services\PaymentService;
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
        $this->seedCatalog();

        if (! Discount::exists()) {
            Discount::create(['name' => 'Adulto mayor', 'type' => 'porcentaje', 'value' => 10, 'valid_from' => today()->startOfYear()->toDateString()]);
            Discount::create(['name' => 'Convenio empresa', 'type' => 'monto', 'value' => 5000, 'valid_from' => today()->toDateString(), 'valid_until' => today()->addMonths(6)->toDateString()]);
            $this->command?->info('Descuentos demo creados.');
        }

        $this->seedAppointments();
        $this->seedPayments();
    }

    /** Módulo 7: pagos de algunas citas atendidas y de los paquetes (algunos parciales). */
    private function seedPayments(): void
    {
        if (Payment::exists()) {
            return;
        }

        $service = app(PaymentService::class);
        $methods = ['efectivo', 'yape', 'plin', 'tarjeta', 'transferencia'];
        $n = 0;

        Appointment::where('status', AppointmentStatus::Atendida)->where('price_cents', '>', 0)->orderBy('starts_at')->get()
            ->each(function (Appointment $a, int $i) use ($service, $methods, &$n) {
                if ($i % 4 === 3) {
                    return; // algunas quedan como deuda
                }
                $service->register($a->patient, ['paid_on' => $a->starts_at->toDateString(), 'method' => $methods[$i % 5], 'reference' => null, 'notes' => null], [
                    ['type' => 'appointment', 'id' => $a->id, 'amount_cents' => $i % 7 === 0 ? intdiv($a->chargeCents(), 2) : $a->chargeCents()],
                ]);
                $n++;
            });

        PatientPackage::whereNull('cancelled_at')->get()->each(function (PatientPackage $p, int $i) use ($service, &$n) {
            $service->register($p->patient, ['paid_on' => $p->purchased_on->toDateString(), 'method' => 'transferencia', 'reference' => 'OP'.(1000 + $i), 'notes' => null], [
                ['type' => 'patient_package', 'id' => $p->id, 'amount_cents' => $i % 2 ? intdiv($p->total_cents, 2) : $p->total_cents],
            ]);
            $n++;
        });

        $this->command?->info("{$n} pagos demo creados.");
    }

    /** Módulo 6: citas de esta semana y la siguiente (sin cruces, horario L–V). */
    private function seedAppointments(): void
    {
        if (Appointment::exists()) {
            return;
        }

        $physios = User::attending()->orderBy('id')->get();
        $service = Service::orderBy('id')->first();
        $patients = Patient::orderBy('id')->limit(20)->get();
        if ($physios->isEmpty() || ! $service || $patients->isEmpty()) {
            return;
        }

        $day = today()->startOfWeek();
        $n = 0;
        for ($d = 0; $d < 12; $d++, $day = $day->addDay()) {
            if ($day->isWeekend()) {
                continue;
            }
            foreach ($physios as $p => $physio) {
                foreach ([9, 11, 15, 17] as $h => $hour) {
                    $patient = $patients[($n++ * 7 + $p) % $patients->count()];
                    $start = $day->copy()->setTime($hour + $p, 0);
                    $past = $start->isPast();
                    Appointment::forceCreate([
                        'patient_id' => $patient->id,
                        'professional_id' => $physio->id,
                        'service_id' => $service->id,
                        'starts_at' => $start,
                        'ends_at' => $start->copy()->addMinutes($service->duration_minutes),
                        'status' => $past ? ($n % 9 === 0 ? AppointmentStatus::NoAsistio : AppointmentStatus::Atendida) : ($h % 2 ? AppointmentStatus::Confirmada : AppointmentStatus::Programada),
                        'price_cents' => $service->price_cents,
                    ]);
                }
            }
        }
        $this->command?->info("{$n} citas demo creadas.");
    }

    /** Módulo 4: servicios, planes y algunos paquetes vendidos. */
    private function seedCatalog(): void
    {
        if (Service::exists()) {
            return;
        }

        $session = Service::create(['name' => 'Sesión de fisioterapia', 'duration_minutes' => 60, 'price_cents' => 8000, 'color' => '#0ea5e9']);
        Service::create(['name' => 'Evaluación inicial', 'duration_minutes' => 60, 'price_cents' => 10000, 'color' => '#8b5cf6']);
        Service::create(['name' => 'Terapia manual', 'duration_minutes' => 45, 'price_cents' => 9000, 'color' => '#22c55e']);
        $plan10 = PackagePlan::create(['service_id' => $session->id, 'name' => 'Paquete 10 sesiones', 'sessions' => 10, 'price_cents' => 70000, 'validity_days' => 90]);
        PackagePlan::create(['service_id' => $session->id, 'name' => 'Paquete 5 sesiones', 'sessions' => 5, 'price_cents' => 37500, 'validity_days' => 45]);

        Patient::query()->orderBy('id')->limit(8)->get()->each(function (Patient $patient, int $i) use ($plan10) {
            $package = PatientPackage::forceCreate([
                'package_plan_id' => $plan10->id, 'service_id' => $plan10->service_id, 'name' => $plan10->name,
                'sessions_total' => 10, 'list_price_cents' => 70000, 'discount_cents' => 0, 'total_cents' => 70000,
                'purchased_on' => today()->subDays(20 + $i * 10)->toDateString(),
                'expires_on' => today()->subDays(20 + $i * 10)->addDays(90)->toDateString(),
                'patient_id' => $patient->id,
            ]);
            foreach (range(1, min(10, 2 + $i)) as $n) {
                $package->allUsages()->create(['used_on' => $package->purchased_on->addDays($n * 3)->min(today())->toDateString()]);
            }
        });

        $this->command?->info('Catálogo y paquetes demo creados.');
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
