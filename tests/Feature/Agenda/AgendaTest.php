<?php

namespace Tests\Feature\Agenda;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\BusinessHour;
use App\Models\ClinicClosure;
use App\Models\PackageUsage;
use App\Models\Patient;
use App\Models\PatientPackage;
use App\Models\Service;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AgendaTest extends TestCase
{
    use RefreshDatabase;

    private User $physio;

    private Patient $patient;

    private Service $service;

    /** Próximo lunes (abierto 08:00–20:00 por defecto). */
    private CarbonImmutable $monday;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(CarbonImmutable::parse('2026-12-07 08:00')); // lunes
        $this->monday = CarbonImmutable::parse('2026-12-14');
        $this->physio = User::factory()->fisioterapeuta()->create();
        $this->patient = Patient::factory()->create();
        $this->service = Service::factory()->create(['price_cents' => 8000, 'duration_minutes' => 60]);
    }

    private function book(array $overrides = [], ?User $user = null)
    {
        return $this->actingAs($user ?? User::factory()->recepcion()->create())->post(route('agenda.store'), [
            'patient_id' => $this->patient->id,
            'professional_id' => $this->physio->id,
            'service_id' => $this->service->id,
            'date' => $this->monday->toDateString(),
            'time' => '10:00',
            'duration_minutes' => 60,
            'notes' => '',
            ...$overrides,
        ]);
    }

    public function test_reception_books_an_appointment_with_service_price(): void
    {
        $this->book()->assertSessionHasNoErrors();

        $a = Appointment::sole();
        $this->assertSame('2026-12-14 10:00', $a->starts_at->format('Y-m-d H:i'));
        $this->assertSame('2026-12-14 11:00', $a->ends_at->format('Y-m-d H:i'));
        $this->assertSame(AppointmentStatus::Programada, $a->status);
        $this->assertSame(8000, $a->price_cents);
    }

    public function test_professional_cannot_be_double_booked(): void
    {
        $this->book()->assertSessionHasNoErrors();
        $other = Patient::factory()->create();

        $this->book(['patient_id' => $other->id, 'time' => '10:30'])->assertSessionHasErrors(['time' => 'El profesional ya tiene una cita en ese horario.']);
        $this->book(['patient_id' => $other->id, 'time' => '11:00'])->assertSessionHasNoErrors(); // contigua: permitido
    }

    public function test_patient_cannot_be_double_booked(): void
    {
        $this->book()->assertSessionHasNoErrors();
        $otherPhysio = User::factory()->fisioterapeuta()->create();

        $this->book(['professional_id' => $otherPhysio->id, 'time' => '09:30'])->assertSessionHasErrors(['time' => 'El paciente ya tiene una cita en ese horario.']);
    }

    public function test_cancelled_appointments_free_the_slot(): void
    {
        $this->book()->assertSessionHasNoErrors();
        $a = Appointment::sole();

        $this->actingAs($this->physio)->post(route('agenda.cancel', $a), ['reason' => 'Paciente avisó'])->assertSessionHasNoErrors();
        $this->assertSame(AppointmentStatus::Cancelada, $a->fresh()->status);

        $this->book()->assertSessionHasNoErrors();
        $this->assertSame(2, Appointment::count());
    }

    public function test_business_hours_and_closures_are_enforced(): void
    {
        $this->book(['time' => '07:30'])->assertSessionHasErrors('time');
        $this->book(['time' => '19:30'])->assertSessionHasErrors('time'); // termina 20:30
        $this->book(['date' => '2026-12-13'])->assertSessionHasErrors('date'); // domingo cerrado

        BusinessHour::where('day_of_week', 6)->update(['is_open' => true, 'opens_at' => '08:00', 'closes_at' => '13:00']);
        $this->book(['date' => '2026-12-12', 'time' => '12:30'])->assertSessionHasErrors('time');

        ClinicClosure::create(['date' => '2026-12-14', 'reason' => 'Aniversario']);
        $this->book()->assertSessionHasErrors(['date' => 'La clínica no atiende ese día (Aniversario).']);
    }

    public function test_only_attending_active_professionals(): void
    {
        $this->book(['professional_id' => User::factory()->recepcion()->create()->id])->assertSessionHasErrors('professional_id');
        $this->book(['professional_id' => User::factory()->fisioterapeuta()->inactive()->create()->id])->assertSessionHasErrors('professional_id');
    }

    public function test_package_session_is_consumed_when_attended_and_returned_on_revert(): void
    {
        $package = PatientPackage::factory()->create(['patient_id' => $this->patient->id, 'service_id' => $this->service->id, 'sessions_total' => 2]);
        $this->travelTo(CarbonImmutable::parse('2026-12-14 09:00'));

        $this->book(['patient_package_id' => $package->id, 'service_id' => ''])->assertSessionHasNoErrors();
        $a = Appointment::sole();
        $this->assertSame(0, $a->price_cents);
        $this->assertSame($this->service->id, $a->service_id);
        $this->assertSame(2, $package->fresh()->remainingSessions()); // reservar no consume

        $user = User::factory()->recepcion()->create();
        $this->actingAs($user)->post(route('agenda.status', $a), ['status' => 'atendida'])->assertSessionHasNoErrors();
        $this->assertSame(1, $package->fresh()->remainingSessions());
        $this->assertSame($a->id, PackageUsage::sole()->appointment_id);

        $this->actingAs($user)->post(route('agenda.status', $a), ['status' => 'no_asistio'])->assertSessionHasNoErrors();
        $this->assertSame(2, $package->fresh()->remainingSessions());
        $this->assertNotNull(PackageUsage::sole()->reverted_at);
    }

    public function test_no_show_does_not_consume_the_package(): void
    {
        $package = PatientPackage::factory()->create(['patient_id' => $this->patient->id, 'service_id' => $this->service->id]);
        $this->travelTo(CarbonImmutable::parse('2026-12-14 12:00'));
        $this->book(['patient_package_id' => $package->id])->assertSessionHasNoErrors();

        $this->actingAs($this->physio)->post(route('agenda.status', Appointment::sole()), ['status' => 'no_asistio'])->assertSessionHasNoErrors();
        $this->assertSame(10, $package->fresh()->remainingSessions());
        $this->assertSame(0, PackageUsage::count());
    }

    public function test_package_cannot_be_overbooked_or_belong_to_another_patient(): void
    {
        $package = PatientPackage::factory()->create(['patient_id' => $this->patient->id, 'service_id' => $this->service->id, 'sessions_total' => 1]);
        $foreign = PatientPackage::factory()->create(['service_id' => $this->service->id]);

        $this->book(['patient_package_id' => $foreign->id])->assertSessionHasErrors('patient_package_id');
        $this->book(['patient_package_id' => $package->id])->assertSessionHasNoErrors();
        $this->book(['patient_package_id' => $package->id, 'time' => '15:00'])->assertSessionHasErrors('patient_package_id');
    }

    public function test_attended_only_from_the_appointment_day(): void
    {
        $this->book()->assertSessionHasNoErrors();

        $this->actingAs($this->physio)->post(route('agenda.status', Appointment::sole()), ['status' => 'atendida'])->assertSessionHasErrors('status');
        $this->actingAs($this->physio)->post(route('agenda.status', Appointment::sole()), ['status' => 'confirmada'])->assertSessionHasNoErrors();
    }

    public function test_rescheduling_checks_overlaps_excluding_itself(): void
    {
        $this->book()->assertSessionHasNoErrors();
        $a = Appointment::sole();

        $this->actingAs($this->physio)->put(route('agenda.update', $a), [
            'patient_id' => $this->patient->id, 'professional_id' => $this->physio->id, 'service_id' => $this->service->id,
            'date' => $this->monday->toDateString(), 'time' => '10:30', 'duration_minutes' => 45,
        ])->assertSessionHasNoErrors();

        $this->assertSame('10:30', $a->fresh()->starts_at->format('H:i'));
        $this->assertSame('11:15', $a->fresh()->ends_at->format('H:i'));
    }

    public function test_cancelled_appointment_cannot_be_rescheduled_or_changed(): void
    {
        $a = Appointment::factory()->create(['status' => AppointmentStatus::Cancelada]);

        $this->actingAs($this->physio)->put(route('agenda.update', $a), [
            'patient_id' => $a->patient_id, 'professional_id' => $a->professional_id, 'service_id' => $a->service_id,
            'date' => $this->monday->toDateString(), 'time' => '10:00', 'duration_minutes' => 60,
        ])->assertForbidden();
        $this->actingAs($this->physio)->post(route('agenda.status', $a), ['status' => 'confirmada'])->assertForbidden();
    }

    public function test_day_and_week_views(): void
    {
        $this->book()->assertSessionHasNoErrors();
        $user = User::factory()->recepcion()->create();

        $this->actingAs($user)->get(route('agenda.index', ['fecha' => '2026-12-14']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('agenda/index')
                ->where('view', 'dia')
                ->has('appointments', 1)
                ->where('appointments.0.start', '10:00')
                ->where('days.0.is_open', true)
                ->where('days.0.opens_at', '08:00'));

        $this->actingAs($user)->get(route('agenda.index', ['fecha' => '2026-12-16', 'vista' => 'semana']))
            ->assertInertia(fn (Assert $page) => $page->where('from', '2026-12-14')->has('days', 7)->has('appointments', 1)->where('days.6.is_open', false));
    }

    public function test_patient_search_returns_usable_packages_and_no_clinical_data(): void
    {
        PatientPackage::factory()->create(['patient_id' => $this->patient->id]);
        PatientPackage::factory()->expired()->create(['patient_id' => $this->patient->id]);

        $this->actingAs(User::factory()->recepcion()->create())
            ->getJson(route('agenda.patients', ['q' => $this->patient->document_number]))
            ->assertOk()
            ->assertJsonCount(1, 'patients')
            ->assertJsonCount(1, 'patients.0.packages')
            ->assertJsonMissingPath('patients.0.notes');
    }

    public function test_patient_appointments_tab(): void
    {
        $this->book()->assertSessionHasNoErrors();

        $this->actingAs(User::factory()->recepcion()->create())->get(route('patients.appointments', $this->patient))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('patients/appointments')->has('appointments', 1));
    }
}
