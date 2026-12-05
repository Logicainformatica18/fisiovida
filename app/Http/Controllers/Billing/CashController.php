<?php

namespace App\Http\Controllers\Billing;

use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Http\Presenters\PaymentPresenter;
use App\Models\Appointment;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Caja: pagos de un día con totales por método. Solo el admin consulta un
 * rango de fechas (ingresos del periodo).
 */
class CashController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Payment::class);
        $user = $request->user();
        $canRange = $user->can('viewIncome', Payment::class);

        $from = $this->date($request->query('desde')) ?? today()->toDateString();
        $to = $canRange ? ($this->date($request->query('hasta')) ?? $from) : $from;
        if ($to < $from) {
            [$from, $to] = [$to, $from];
        }
        $method = PaymentMethod::tryFrom((string) $request->query('metodo'));

        $payments = Payment::query()
            ->with(['patient', 'creator:id,name', 'voider:id,name', 'allocations.allocatable' => fn (MorphTo $m) => $m->morphWith([Appointment::class => ['service:id,name']])])
            ->whereBetween('paid_on', [$from, $to])
            ->when($method, fn ($q) => $q->where('method', $method->value))
            ->orderByDesc('paid_on')->orderByDesc('number')
            ->get();

        $active = $payments->reject(fn (Payment $p) => $p->isVoided());
        $byMethod = collect(PaymentMethod::cases())->map(fn (PaymentMethod $m) => [
            'method' => $m->value,
            'label' => $m->label(),
            'count' => $active->where('method', $m)->count(),
            'total_cents' => $active->where('method', $m)->sum('amount_cents'),
        ])->values();

        return Inertia::render('payments/index', [
            'filters' => ['desde' => $from, 'hasta' => $to, 'metodo' => $method?->value ?? ''],
            'payments' => $payments->map(fn (Payment $p) => PaymentPresenter::payment($p, $user)),
            'totals' => ['total_cents' => $active->sum('amount_cents'), 'count' => $active->count(), 'voided' => $payments->count() - $active->count(), 'by_method' => $byMethod],
            'methods' => PaymentMethod::options(),
            'can' => ['range' => $canRange],
        ]);
    }

    private function date(mixed $value): ?string
    {
        if (! is_string($value) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }

        try {
            return Carbon::createFromFormat('!Y-m-d', $value)->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }
}
