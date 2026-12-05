<?php

namespace Tests\Feature;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\Patient;
use App\Models\PatientPackage;
use App\Models\Payment;
use App\Models\User;
use App\Services\PaymentService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_the_login_page()
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_authenticated_users_can_visit_the_dashboard()
    {
        $this->actingAs($user = User::factory()->create());

        $this->get('/dashboard')->assertOk();
    }

    private function scenario(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-14 12:00'));
        $recent = Patient::factory()->create();
        $future = Patient::factory()->create();
        $old = Patient::factory()->create();
        $cancelledOnly = Patient::factory()->create();

        Appointment::factory()->at('2026-12-14 09:00')->create(['patient_id' => $recent->id, 'status' => AppointmentStatus::Atendida, 'price_cents' => 8000]);
        Appointment::factory()->at('2026-12-14 15:00')->create(['patient_id' => $future->id]);
        Appointment::factory()->at('2026-12-14 16:00')->create(['patient_id' => $cancelledOnly->id, 'status' => AppointmentStatus::Cancelada]);
        Appointment::factory()->at('2026-08-01 10:00')->create(['patient_id' => $old->id, 'status' => AppointmentStatus::Atendida, 'price_cents' => 5000]);
        $package = PatientPackage::factory()->create(['patient_id' => $future->id, 'total_cents' => 70000]);

        $this->actingAs(User::factory()->recepcion()->create());
        app(PaymentService::class)->register($future, ['paid_on' => '2026-12-14', 'method' => 'yape', 'reference' => null, 'notes' => null], [
            ['type' => 'patient_package', 'id' => $package->id, 'amount_cents' => 20000],
        ]);
        Payment::factory()->create(['paid_on' => '2026-11-20', 'amount_cents' => 10000]);
        Payment::factory()->create(['paid_on' => '2026-12-02', 'amount_cents' => 9999, 'voided_at' => now()]);
    }

    public function test_indicators_for_reception_without_income()
    {
        $this->scenario();

        $this->actingAs(User::factory()->recepcion()->create())->get('/dashboard')
            ->assertInertia(fn (Assert $page) => $page->component('dashboard')
                ->where('active_patients.count', 2)
                ->where('today.total', 2)
                ->where('today.attended', 1)
                ->where('today.pending', 1)
                ->has('today.appointments', 2)
                ->where('today.appointments.0.notes', null)
                ->where('pending_payments.total_cents', 8000 + 5000 + 50000)
                ->where('pending_payments.patients', 3)
                ->where('pending_payments.top.0.debt_cents', 50000)
                ->where('income', null));
    }

    public function test_admin_sees_monthly_income()
    {
        $this->scenario();

        $this->actingAs(User::factory()->admin()->create())->get('/dashboard')
            ->assertInertia(fn (Assert $page) => $page
                ->where('income.total_cents', 20000)
                ->where('income.count', 1)
                ->where('income.previous_total_cents', 10000)
                ->has('income.daily', 14)
                ->where('income.daily.13.total_cents', 20000)
                ->where('income.by_method.1.total_cents', 20000));
    }

    public function test_physio_sees_own_appointments_marked()
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-14 08:00'));
        $physio = User::factory()->fisioterapeuta()->create();
        Appointment::factory()->at('2026-12-14 09:00')->create(['professional_id' => $physio->id]);
        Appointment::factory()->at('2026-12-14 10:00')->create();

        $this->actingAs($physio)->get('/dashboard')
            ->assertInertia(fn (Assert $page) => $page->where('today.appointments.0.mine', true)->where('today.appointments.1.mine', false)->where('income', null));
    }
}
