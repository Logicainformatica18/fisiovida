<?php

namespace Tests\Feature\Billing;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\AuditLog;
use App\Models\Discount;
use App\Models\Patient;
use App\Models\PatientPackage;
use App\Models\Payment;
use App\Models\Service;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PaymentTest extends TestCase
{
    use RefreshDatabase;

    private Patient $patient;

    private User $reception;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(CarbonImmutable::parse('2026-12-14 12:00')); // lunes
        $this->patient = Patient::factory()->create();
        $this->reception = User::factory()->recepcion()->create();
    }

    private function appointment(array $attributes = []): Appointment
    {
        return Appointment::factory()->at('2026-12-14 09:00')->create(['patient_id' => $this->patient->id, 'status' => AppointmentStatus::Atendida, 'price_cents' => 8000, ...$attributes]);
    }

    private function pay(array $allocations, array $overrides = [], ?User $user = null)
    {
        return $this->actingAs($user ?? $this->reception)->post(route('patients.payments.store', $this->patient), [
            'paid_on' => '2026-12-14',
            'method' => 'yape',
            'reference' => '123456',
            'notes' => '',
            'allocations' => $allocations,
            ...$overrides,
        ]);
    }

    public function test_partial_payments_reduce_the_balance(): void
    {
        $a = $this->appointment();
        $package = PatientPackage::factory()->create(['patient_id' => $this->patient->id, 'total_cents' => 70000]);

        $this->pay([['type' => 'appointment', 'id' => $a->id, 'amount' => '50'], ['type' => 'patient_package', 'id' => $package->id, 'amount' => '300.50']])
            ->assertSessionHasNoErrors();

        $payment = Payment::sole();
        $this->assertSame(1, $payment->number);
        $this->assertSame('R-000001', $payment->receiptNumber());
        $this->assertSame(35050, $payment->amount_cents);
        $this->assertSame(3000, $a->balanceCents());
        $this->assertSame(39950, $package->balanceCents());
        $this->assertSame($this->reception->id, $payment->created_by);

        $this->pay([['type' => 'appointment', 'id' => $a->id, 'amount' => '30']])->assertSessionHasNoErrors();
        $this->assertSame(2, Payment::max('number'));
        $this->assertSame(0, $a->fresh()->balanceCents());
    }

    public function test_cannot_pay_more_than_the_balance_or_other_patients_charges(): void
    {
        $a = $this->appointment();
        $foreign = Appointment::factory()->create(['status' => AppointmentStatus::Atendida]);

        $this->pay([['type' => 'appointment', 'id' => $a->id, 'amount' => '80.01']])->assertSessionHasErrors('allocations.0.amount');
        $this->pay([['type' => 'appointment', 'id' => $foreign->id, 'amount' => '10']])->assertSessionHasErrors('allocations.0.amount');
        $this->pay([['type' => 'appointment', 'id' => $a->id, 'amount' => '0']])->assertSessionHasErrors('allocations');
        $this->pay([['type' => 'appointment', 'id' => $a->id, 'amount' => '10']], ['paid_on' => '2026-12-15'])->assertSessionHasErrors('paid_on');
        $this->pay([['type' => 'appointment', 'id' => $a->id, 'amount' => '10']], ['method' => 'bitcoin'])->assertSessionHasErrors('method');
        $this->assertSame(0, Payment::count());
    }

    public function test_no_show_and_cancelled_appointments_are_not_chargeable(): void
    {
        $noShow = $this->appointment(['status' => AppointmentStatus::NoAsistio]);
        $this->pay([['type' => 'appointment', 'id' => $noShow->id, 'amount' => '10']])->assertSessionHasErrors('allocations.0.amount');

        $this->actingAs($this->reception)->get(route('patients.payments.index', $this->patient))
            ->assertInertia(fn (Assert $page) => $page->component('patients/payments')->has('charges', 0)->where('debt_cents', 0));
    }

    public function test_tab_shows_debt_charges_and_history(): void
    {
        $attended = $this->appointment();
        Appointment::factory()->at('2026-12-16 10:00')->create(['patient_id' => $this->patient->id, 'price_cents' => 8000]); // futura: no es deuda
        PatientPackage::factory()->create(['patient_id' => $this->patient->id, 'total_cents' => 70000]);
        $this->pay([['type' => 'appointment', 'id' => $attended->id, 'amount' => '20']])->assertSessionHasNoErrors();

        $this->actingAs($this->reception)->get(route('patients.payments.index', $this->patient))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('patients/payments')
                ->where('debt_cents', 6000 + 70000)
                ->has('charges', 3)
                ->has('payments', 1)
                ->where('payments.0.number', 'R-000001')
                ->where('payments.0.allocations.0.amount_cents', 2000)
                ->where('payments.0.can.void', false));
    }

    public function test_only_admin_voids_and_voided_payments_stop_counting(): void
    {
        $a = $this->appointment();
        $this->pay([['type' => 'appointment', 'id' => $a->id, 'amount' => '80']])->assertSessionHasNoErrors();
        $payment = Payment::sole();

        $this->actingAs($this->reception)->post(route('patients.payments.void', [$this->patient, $payment]), ['reason' => 'Error'])->assertForbidden();
        $this->actingAs(User::factory()->fisioterapeuta()->create())->post(route('patients.payments.void', [$this->patient, $payment]), ['reason' => 'Error'])->assertForbidden();

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->post(route('patients.payments.void', [$this->patient, $payment]), ['reason' => ''])->assertSessionHasErrors('reason');
        $this->actingAs($admin)->post(route('patients.payments.void', [$this->patient, $payment]), ['reason' => 'Monto equivocado'])->assertSessionHasNoErrors();

        $payment->refresh();
        $this->assertTrue($payment->isVoided());
        $this->assertSame($admin->id, $payment->voided_by);
        $this->assertSame(8000, $a->balanceCents());
        $this->assertSame(1, Payment::count()); // nunca se borra

        // El número no se reutiliza.
        $this->pay([['type' => 'appointment', 'id' => $a->id, 'amount' => '80']])->assertSessionHasNoErrors();
        $this->assertSame(2, Payment::max('number'));
    }

    public function test_payments_cannot_be_deleted(): void
    {
        $this->expectException(\LogicException::class);
        Payment::factory()->create()->delete();
    }

    public function test_paid_appointment_cannot_be_cancelled_marked_no_show_or_change_service(): void
    {
        $a = $this->appointment(['status' => AppointmentStatus::Confirmada]);
        $this->pay([['type' => 'appointment', 'id' => $a->id, 'amount' => '80']])->assertSessionHasNoErrors();

        $this->actingAs($this->reception)->post(route('agenda.cancel', $a), ['reason' => 'No viene'])->assertSessionHasErrors('reason');
        $this->actingAs($this->reception)->post(route('agenda.status', $a), ['status' => 'no_asistio'])->assertSessionHasErrors('status');
        $this->assertSame(AppointmentStatus::Confirmada, $a->fresh()->status);

        $other = Service::factory()->create();
        $this->actingAs($this->reception)->put(route('agenda.update', $a), [
            'patient_id' => $a->patient_id, 'professional_id' => $a->professional_id, 'service_id' => $other->id,
            'date' => '2026-12-14', 'time' => '09:00', 'duration_minutes' => 60,
        ])->assertSessionHasErrors('service_id');
    }

    public function test_paid_package_cannot_be_cancelled(): void
    {
        $package = PatientPackage::factory()->create(['patient_id' => $this->patient->id]);
        $this->pay([['type' => 'patient_package', 'id' => $package->id, 'amount' => '100']])->assertSessionHasNoErrors();

        $this->actingAs(User::factory()->admin()->create())
            ->post(route('patients.packages.cancel', [$this->patient, $package]), ['reason' => 'Se arrepintió'])
            ->assertSessionHasErrors('reason');
        $this->assertNull($package->fresh()->cancelled_at);
    }

    public function test_discount_on_appointment_before_payment(): void
    {
        $a = $this->appointment();
        $discount = Discount::factory()->create(['type' => 'porcentaje', 'value' => 25]);

        $this->actingAs($this->reception)->post(route('patients.payments.discount', [$this->patient, $a]), ['manual_discount_type' => 'monto', 'manual_discount_value' => '10', 'discount_reason' => 'x'])
            ->assertSessionHasErrors('manual_discount_type');

        $this->actingAs($this->reception)->post(route('patients.payments.discount', [$this->patient, $a]), ['discount_id' => $discount->id])->assertSessionHasNoErrors();
        $this->assertSame(2000, $a->fresh()->discount_cents);
        $this->assertSame(6000, $a->fresh()->chargeCents());

        // Solo una vez.
        $this->actingAs($this->reception)->post(route('patients.payments.discount', [$this->patient, $a]), ['discount_id' => $discount->id])->assertSessionHasErrors('discount_id');

        $b = $this->appointment(['starts_at' => '2026-12-14 15:00', 'ends_at' => '2026-12-14 16:00']);
        $this->pay([['type' => 'appointment', 'id' => $b->id, 'amount' => '10']])->assertSessionHasNoErrors();
        $this->actingAs(User::factory()->admin()->create())->post(route('patients.payments.discount', [$this->patient, $b]), ['manual_discount_type' => 'monto', 'manual_discount_value' => '10', 'discount_reason' => 'Cortesía'])
            ->assertSessionHasErrors('discount_id');
    }

    public function test_receipt_pdf_is_audited(): void
    {
        $a = $this->appointment();
        $this->pay([['type' => 'appointment', 'id' => $a->id, 'amount' => '80']])->assertSessionHasNoErrors();
        $payment = Payment::sole();

        $response = $this->actingAs($this->reception)->get(route('patients.payments.receipt', [$this->patient, $payment]));
        $response->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $response->getContent());

        $this->assertTrue(AuditLog::where('event', 'printed')->where('auditable_type', 'payment')->where('auditable_id', $payment->id)->exists());
        $other = Patient::factory()->create();
        $this->actingAs($this->reception)->get(route('patients.payments.receipt', [$other, $payment]))->assertNotFound();
    }

    public function test_cash_view_by_day_and_range_only_for_admin(): void
    {
        Payment::factory()->create(['paid_on' => '2026-12-14', 'amount_cents' => 5000, 'method' => 'efectivo']);
        Payment::factory()->create(['paid_on' => '2026-12-14', 'amount_cents' => 3000, 'method' => 'yape']);
        Payment::factory()->create(['paid_on' => '2026-12-14', 'amount_cents' => 9999, 'voided_at' => now()]);
        Payment::factory()->create(['paid_on' => '2026-12-10', 'amount_cents' => 7000]);

        $this->actingAs($this->reception)->get(route('cash.index', ['desde' => '2026-12-01', 'hasta' => '2026-12-31']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('payments/index')
                ->where('filters.desde', '2026-12-01')->where('filters.hasta', '2026-12-01') // recepción: un solo día
                ->has('payments', 0)
                ->where('can.range', false));

        $this->actingAs($this->reception)->get(route('cash.index'))
            ->assertInertia(fn (Assert $page) => $page->has('payments', 3)->where('totals.total_cents', 8000)->where('totals.voided', 1)->where('totals.by_method.1.total_cents', 3000));

        $this->actingAs(User::factory()->admin()->create())->get(route('cash.index', ['desde' => '2026-12-01', 'hasta' => '2026-12-31']))
            ->assertInertia(fn (Assert $page) => $page->has('payments', 4)->where('totals.total_cents', 15000)->where('can.range', true));
    }

    public function test_package_tab_shows_paid_and_balance(): void
    {
        $package = PatientPackage::factory()->create(['patient_id' => $this->patient->id, 'total_cents' => 70000]);
        $this->pay([['type' => 'patient_package', 'id' => $package->id, 'amount' => '200']])->assertSessionHasNoErrors();

        $this->actingAs($this->reception)->get(route('patients.packages.index', $this->patient))
            ->assertInertia(fn (Assert $page) => $page->where('packages.0.paid_cents', 20000)->where('packages.0.balance_cents', 50000));
    }
}
