<?php

namespace App\Http\Controllers;

use App\Enums\AppointmentStatus;
use App\Enums\PaymentMethod;
use App\Http\Presenters\AppointmentPresenter;
use App\Models\Appointment;
use App\Models\Patient;
use App\Models\PatientPackage;
use App\Models\Payment;
use App\Support\ClinicSettings;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Inicio: pacientes activos, sesiones de hoy, pagos pendientes e ingresos del mes (admin). */
class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $user = $request->user();
        $today = CarbonImmutable::today();

        $todayAppointments = Appointment::query()
            ->with(['patient', 'professional:id,name,agenda_color', 'service:id,name,color', 'package:id,name'])
            ->between($today, $today->addDay())
            ->where('status', '!=', AppointmentStatus::Cancelada->value)
            ->orderBy('starts_at')
            ->get();

        return Inertia::render('dashboard', [
            'active_patients' => [
                'count' => $this->activePatients($today),
                'days' => ClinicSettings::get('active_patient_days'),
                'total' => Patient::count(),
            ],
            'today' => [
                'date' => $today->toDateString(),
                'total' => $todayAppointments->count(),
                'pending' => $todayAppointments->whereIn('status', [AppointmentStatus::Programada, AppointmentStatus::Confirmada])->count(),
                'attended' => $todayAppointments->where('status', AppointmentStatus::Atendida)->count(),
                'no_show' => $todayAppointments->where('status', AppointmentStatus::NoAsistio)->count(),
                'appointments' => $todayAppointments->map(fn (Appointment $a) => [
                    ...AppointmentPresenter::appointment($a, $user),
                    'notes' => null,
                    'mine' => $a->professional_id === $user->id,
                ]),
            ],
            'pending_payments' => $this->pendingPayments(),
            'income' => $user->can('viewIncome', Payment::class) ? $this->income($today) : null,
        ]);
    }

    private function activePatients(CarbonImmutable $today): int
    {
        $since = $today->subDays((int) ClinicSettings::get('active_patient_days'));

        return Patient::query()
            ->whereHas('appointments', fn ($q) => $q->where('starts_at', '>=', $since->format('Y-m-d H:i:s'))->where('status', '!=', AppointmentStatus::Cancelada->value))
            ->count();
    }

    /** Deuda: saldo de citas atendidas + saldo de paquetes (misma regla que la pestaña Pagos). */
    private function pendingPayments(): array
    {
        $byPatient = [];

        Appointment::query()->withPaid()
            ->where('status', AppointmentStatus::Atendida->value)->where('price_cents', '>', 0)
            ->get(['id', 'patient_id', 'status', 'price_cents', 'discount_cents'])
            ->each(function (Appointment $a) use (&$byPatient) {
                $byPatient[$a->patient_id] = ($byPatient[$a->patient_id] ?? 0) + $a->balanceCents();
            });

        PatientPackage::query()->withPaid()
            ->whereNull('cancelled_at')->where('total_cents', '>', 0)
            ->get(['id', 'patient_id', 'cancelled_at', 'total_cents'])
            ->each(function (PatientPackage $p) use (&$byPatient) {
                $byPatient[$p->patient_id] = ($byPatient[$p->patient_id] ?? 0) + $p->balanceCents();
            });

        $byPatient = array_filter($byPatient);
        arsort($byPatient);
        $top = array_slice($byPatient, 0, 8, true);
        $names = Patient::withTrashed()->whereKey(array_keys($top))->get()->keyBy('id');

        return [
            'total_cents' => array_sum($byPatient),
            'patients' => count($byPatient),
            'top' => collect($top)->map(fn (int $cents, int $id) => [
                'patient_id' => $id,
                'name' => $names[$id]?->full_name,
                'code' => $names[$id]?->code,
                'debt_cents' => $cents,
            ])->values(),
        ];
    }

    private function income(CarbonImmutable $today): array
    {
        $start = $today->startOfMonth();
        $previousStart = $start->subMonth();

        $month = Payment::active()->whereBetween('paid_on', [$start->toDateString(), $today->endOfMonth()->toDateString()])->get(['paid_on', 'method', 'amount_cents']);
        $previous = (int) Payment::active()->whereBetween('paid_on', [$previousStart->toDateString(), $start->subDay()->toDateString()])->sum('amount_cents');

        $days = [];
        for ($d = $start; $d->lte($today); $d = $d->addDay()) {
            $days[] = ['date' => $d->toDateString(), 'total_cents' => (int) $month->filter(fn (Payment $p) => $p->paid_on->isSameDay($d))->sum('amount_cents')];
        }

        return [
            'month' => $start->toDateString(),
            'total_cents' => (int) $month->sum('amount_cents'),
            'count' => $month->count(),
            'previous_total_cents' => $previous,
            'by_method' => collect(PaymentMethod::cases())->map(fn (PaymentMethod $m) => [
                'method' => $m->value,
                'label' => $m->label(),
                'total_cents' => (int) $month->where('method', $m)->sum('amount_cents'),
            ])->values(),
            'daily' => $days,
        ];
    }
}
