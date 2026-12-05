<?php

namespace App\Http\Controllers;

use App\Enums\AppointmentStatus;
use App\Http\Presenters\AppointmentPresenter;
use App\Http\Presenters\PatientPresenter;
use App\Http\Requests\Agenda\AppointmentRequest;
use App\Models\Appointment;
use App\Models\BusinessHour;
use App\Models\ClinicClosure;
use App\Models\Patient;
use App\Models\PatientPackage;
use App\Models\Service;
use App\Models\User;
use App\Services\AppointmentScheduler;
use App\Support\ClinicSettings;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Agenda: vista día (columna por profesional), semana y lista en el celular. */
class AgendaController extends Controller
{
    public function __construct(private AppointmentScheduler $scheduler) {}

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Appointment::class);

        $filters = $request->validate([
            'fecha' => ['nullable', 'date_format:Y-m-d'],
            'vista' => ['nullable', 'in:dia,semana'],
            'profesional' => ['nullable', 'integer'],
        ]);

        $view = $filters['vista'] ?? 'dia';
        $date = isset($filters['fecha']) ? CarbonImmutable::parse($filters['fecha']) : today()->toImmutable();
        $from = $view === 'semana' ? $date->startOfWeek(CarbonImmutable::MONDAY) : $date->startOfDay();
        $to = $view === 'semana' ? $from->addDays(7) : $from->addDay();

        $appointments = Appointment::query()
            ->between($from, $to)
            ->with(['patient:id,first_name,last_name,code,phone,guardian_phone', 'service:id,name,color', 'professional:id,name,agenda_color', 'package:id,name'])
            ->when($filters['profesional'] ?? null, fn ($q, $id) => $q->where('professional_id', $id))
            ->orderBy('starts_at')
            ->get();

        $professionals = User::query()
            ->where(fn ($q) => $q->where(fn ($q) => $q->where('is_active', true)->where('attends_patients', true))
                ->orWhereIn('id', $appointments->pluck('professional_id')->unique()))
            ->orderBy('name')
            ->get(['id', 'name', 'agenda_color']);

        $days = collect(range(0, $view === 'semana' ? 6 : 0))->map(function (int $offset) use ($from) {
            $day = $from->addDays($offset);
            $hours = BusinessHour::where('day_of_week', $day->dayOfWeekIso)->first();
            $closure = ClinicClosure::where('date', $day->toDateString())->first();

            return [
                'date' => $day->toDateString(),
                'is_open' => (bool) $hours?->is_open && ! $closure,
                'opens_at' => BusinessHour::shortTime($hours?->opens_at),
                'closes_at' => BusinessHour::shortTime($hours?->closes_at),
                'closure' => $closure?->reason,
            ];
        });

        return Inertia::render('agenda/index', [
            'view' => $view,
            'date' => $date->toDateString(),
            'from' => $from->toDateString(),
            'days' => $days,
            'professionals' => $professionals->map(fn (User $u) => ['id' => $u->id, 'name' => $u->name, 'color' => $u->agenda_color]),
            'professionalFilter' => (string) ($filters['profesional'] ?? ''),
            'appointments' => $appointments->map(fn (Appointment $a) => AppointmentPresenter::appointment($a, $request->user())),
            'services' => Service::active()->orderBy('name')->get(['id', 'name', 'duration_minutes', 'price_cents'])
                ->map(fn (Service $s) => ['value' => (string) $s->id, 'label' => $s->name, 'duration' => $s->duration_minutes, 'price_cents' => $s->price_cents]),
            'defaultMinutes' => (int) ClinicSettings::get('default_appointment_minutes'),
            'statuses' => AppointmentStatus::options(),
        ]);
    }

    public function store(AppointmentRequest $request): RedirectResponse
    {
        $appointment = $this->scheduler->save(new Appointment, $request->appointmentData());

        return back()->with('success', 'Cita agendada para el '.$appointment->starts_at->format('d/m/Y \a \l\a\s H:i').'.');
    }

    public function update(AppointmentRequest $request, Appointment $appointment): RedirectResponse
    {
        $this->scheduler->save($appointment, $request->appointmentData());

        return back()->with('success', 'Cita actualizada.');
    }

    public function status(Request $request, Appointment $appointment): RedirectResponse
    {
        Gate::authorize('changeStatus', $appointment);

        $validated = $request->validate([
            'status' => ['required', Rule::in([AppointmentStatus::Programada->value, AppointmentStatus::Confirmada->value, AppointmentStatus::Atendida->value, AppointmentStatus::NoAsistio->value])],
        ], attributes: ['status' => 'el estado']);

        $status = AppointmentStatus::from($validated['status']);
        $this->scheduler->changeStatus($appointment, $status);

        return back()->with('success', "Cita marcada como «{$status->label()}».");
    }

    public function cancel(Request $request, Appointment $appointment): RedirectResponse
    {
        Gate::authorize('cancel', $appointment);

        $validated = $request->validate(['reason' => ['required', 'string', 'max:500']], attributes: ['reason' => 'el motivo']);

        $this->scheduler->cancel($appointment, $validated['reason'], $request->user());

        return back()->with('success', 'Cita cancelada.');
    }

    /** Búsqueda de pacientes para el combobox (datos administrativos, sin nada clínico). */
    public function searchPatients(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Patient::class);

        $term = trim((string) $request->query('q', ''));
        if (mb_strlen($term) < 2) {
            return response()->json(['patients' => []]);
        }

        $patients = Patient::query()->search(mb_substr($term, 0, 100))
            ->with(['packages' => fn ($q) => $q->withUsage()->whereNull('cancelled_at')])
            ->orderBy('last_name')->orderBy('first_name')
            ->limit(10)
            ->get();

        return response()->json(['patients' => $patients->map(fn (Patient $p) => [
            'id' => $p->id,
            'name' => $p->sortable_name,
            'code' => $p->code,
            'document' => $p->document_type->shortLabel().' '.$p->document_number,
            'phone' => $p->phone ?: $p->guardian_phone,
            'packages' => $p->packages->filter(fn (PatientPackage $pkg) => $pkg->isUsable())->values()->map(fn (PatientPackage $pkg) => [
                'value' => (string) $pkg->id,
                'label' => "{$pkg->name} · quedan {$pkg->remainingSessions()}",
                'service_id' => $pkg->service_id,
            ]),
        ])])->header('Cache-Control', 'private, no-store');
    }

    /** Pestaña Citas de la ficha del paciente. */
    public function patientAppointments(Request $request, Patient $patient): Response
    {
        Gate::authorize('view', $patient);

        $patient->load('latestConsent');
        $appointments = $patient->appointments()
            ->with(['service:id,name,color', 'professional:id,name,agenda_color', 'package:id,name'])
            ->orderByDesc('starts_at')
            ->limit(200)
            ->get();

        return Inertia::render('patients/appointments', [
            'patient' => PatientPresenter::header($patient),
            'appointments' => $appointments->map(fn (Appointment $a) => AppointmentPresenter::appointment($a, $request->user())),
        ]);
    }
}
