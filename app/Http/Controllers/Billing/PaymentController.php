<?php

namespace App\Http\Controllers\Billing;

use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Http\Presenters\DiscountPresenter;
use App\Http\Presenters\PatientPresenter;
use App\Http\Presenters\PaymentPresenter;
use App\Models\Appointment;
use App\Models\Patient;
use App\Models\Payment;
use App\Services\DiscountService;
use App\Services\PaymentService;
use App\Support\Audit;
use App\Support\ClinicSettings;
use App\Support\Money;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Pestaña Pagos del paciente: cargos, saldo, registro, anulación y comprobante. */
class PaymentController extends Controller
{
    public function __construct(private PaymentService $payments) {}

    public function index(Request $request, Patient $patient): Response
    {
        Gate::authorize('viewAny', Payment::class);
        $user = $request->user();

        $patient->load('latestConsent');
        $appointments = $this->payments->chargeableAppointments($patient);
        $packages = $this->payments->chargeablePackages($patient)->load('discountApplication.applier:id,name');

        $charges = collect([...$packages, ...$appointments])
            ->map(fn ($c) => PaymentPresenter::charge($c, $user))
            ->sortBy('date')->values();

        $history = $patient->payments()
            ->with(['creator:id,name', 'voider:id,name', 'allocations.allocatable' => fn (MorphTo $m) => $m->morphWith([Appointment::class => ['service:id,name']])])
            ->orderByDesc('paid_on')->orderByDesc('number')
            ->get();

        return Inertia::render('patients/payments', [
            'patient' => PatientPresenter::header($patient),
            'debt_cents' => $this->payments->debtCents($appointments, $packages),
            'charges' => $charges,
            'payments' => $history->map(fn (Payment $p) => PaymentPresenter::payment($p, $user)),
            'methods' => PaymentMethod::options(),
            'discounts' => DiscountPresenter::available(),
            'can' => [
                'pay' => $user->can('create', [Payment::class, $patient]),
                'manualDiscount' => $user->isAdmin(),
            ],
        ]);
    }

    public function store(Request $request, Patient $patient): RedirectResponse
    {
        Gate::authorize('create', [Payment::class, $patient]);

        $validated = $request->validate([
            'paid_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today', 'after:'.now()->subYear()->toDateString()],
            'method' => ['required', Rule::enum(PaymentMethod::class)],
            'reference' => ['nullable', 'string', 'max:60'],
            'notes' => ['nullable', 'string', 'max:500'],
            'allocations' => ['required', 'array', 'min:1', 'max:50'],
            'allocations.*.type' => ['required', Rule::in(['appointment', 'patient_package'])],
            'allocations.*.id' => ['required', 'integer'],
            'allocations.*.amount' => ['required', ...Money::rule()],
        ], attributes: [
            'paid_on' => 'la fecha', 'method' => 'el método', 'reference' => 'el N.° de operación',
            'notes' => 'la nota', 'allocations' => 'los cargos', 'allocations.*.amount' => 'el monto',
        ]);

        $payment = $this->payments->register($patient, $validated, array_map(fn (array $a) => [
            'type' => $a['type'],
            'id' => (int) $a['id'],
            'amount_cents' => Money::toCents($a['amount']),
        ], $validated['allocations']));

        return back()->with('success', 'Pago '.$payment->receiptNumber().' registrado por '.Money::format($payment->amount_cents).'.');
    }

    public function void(Request $request, Patient $patient, Payment $payment): RedirectResponse
    {
        Gate::authorize('void', $payment);
        $validated = $request->validate(['reason' => ['required', 'string', 'max:500']], attributes: ['reason' => 'el motivo']);

        $this->payments->void($payment, $validated['reason'], $request->user());

        return back()->with('success', 'Pago '.$payment->receiptNumber().' anulado.');
    }

    /** Comprobante interno en PDF (no es comprobante SUNAT). */
    public function receipt(Patient $patient, Payment $payment): \Illuminate\Http\Response
    {
        Gate::authorize('view', $payment);
        $payment->load(['creator:id,name', 'allocations.allocatable' => fn (MorphTo $m) => $m->morphWith([Appointment::class => ['service:id,name']])]);

        Audit::record('printed', $payment);

        return Pdf::loadView('pdf.receipt', [
            'payment' => $payment,
            'patient' => $patient,
            'clinic' => ClinicSettings::all(),
            'lines' => $payment->allocations->map(fn ($a) => ['description' => PaymentPresenter::describe($a->allocatable), 'amount' => Money::format($a->amount_cents)]),
        ])->setPaper('a5')->setOption('isFontSubsettingEnabled', true)->stream($payment->receiptNumber().'.pdf');
    }

    /** Descuento en una cita (antes de cualquier pago, una sola vez). */
    public function discount(Request $request, Patient $patient, Appointment $appointment, DiscountService $discounts): RedirectResponse
    {
        Gate::authorize('create', [Payment::class, $patient]);
        $validated = $request->validate(DiscountService::rules(), attributes: DiscountService::attributes());

        DB::transaction(function () use ($appointment, $validated, $discounts, $request) {
            $appointment = Appointment::whereKey($appointment->id)->lockForUpdate()->firstOrFail();
            if ($appointment->chargeCents() === 0 || $appointment->discount_cents > 0 || $appointment->hasActivePayments()) {
                throw ValidationException::withMessages(['discount_id' => 'Solo se puede aplicar un descuento a una cita cobrable, sin pagos y sin otro descuento.']);
            }

            $discount = $discounts->resolve($validated, $appointment->price_cents, $request->user());
            if (! $discount) {
                throw ValidationException::withMessages(['discount_id' => 'Elige un descuento.']);
            }

            $appointment->discount_cents = $discount['amount_cents'];
            $appointment->save();
            $discounts->record($appointment, $discount, $request->user());
        });

        return back()->with('success', 'Descuento aplicado a la cita.');
    }
}
