<?php

namespace App\Http\Controllers;

use App\Http\Presenters\DiscountPresenter;
use App\Http\Presenters\PackagePresenter;
use App\Http\Presenters\PatientPresenter;
use App\Models\PackagePlan;
use App\Models\PackageUsage;
use App\Models\Patient;
use App\Models\PatientPackage;
use App\Services\DiscountService;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Pestaña Paquetes: venta, consumo de sesiones, ampliación y anulación. */
class PatientPackageController extends Controller
{
    public function index(Request $request, Patient $patient): Response
    {
        Gate::authorize('viewAny', PatientPackage::class);

        $patient->load('latestConsent');
        $packages = $patient->packages()
            ->withUsage()
            ->withPaid()
            ->with(['service:id,name', 'creator:id,name', 'discountApplication.applier:id,name', 'allUsages.creator:id,name', 'extensions.creator:id,name'])
            ->orderByDesc('purchased_on')->orderByDesc('id')
            ->get();

        return Inertia::render('patients/packages', [
            'patient' => PatientPresenter::header($patient),
            'packages' => $packages->map(fn (PatientPackage $p) => PackagePresenter::package($p, $request->user())),
            'plans' => PackagePlan::active()->with('service:id,name')->orderBy('name')->get()->map(fn (PackagePlan $p) => [
                'value' => (string) $p->id,
                'label' => "{$p->name} · {$p->sessions} sesiones · ".Money::format($p->price_cents),
                'price_cents' => $p->price_cents,
                'validity_days' => $p->validity_days,
            ]),
            'discounts' => DiscountPresenter::available(),
            'can' => [
                'sell' => $request->user()->can('create', [PatientPackage::class, $patient]),
                'manualDiscount' => $request->user()->isAdmin(),
            ],
        ]);
    }

    public function store(Request $request, Patient $patient, DiscountService $discounts): RedirectResponse
    {
        Gate::authorize('create', [PatientPackage::class, $patient]);

        $validated = $request->validate([
            'package_plan_id' => ['required', 'integer', 'exists:package_plans,id'],
            'purchased_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today', 'after:'.now()->subYear()->toDateString()],
            ...DiscountService::rules(),
        ], attributes: ['package_plan_id' => 'el paquete', 'purchased_on' => 'la fecha de compra', ...DiscountService::attributes()]);

        $plan = PackagePlan::findOrFail($validated['package_plan_id']);
        if (! $plan->is_active) {
            throw ValidationException::withMessages(['package_plan_id' => 'Ese paquete ya no está disponible.']);
        }

        $package = $this->sell($patient, $plan, $validated['purchased_on']);
        $discount = $discounts->resolve($validated, $package->list_price_cents, $request->user());

        DB::transaction(function () use ($package, $discount, $discounts, $request) {
            if ($discount) {
                $package->discount_cents = $discount['amount_cents'];
                $package->total_cents = $package->list_price_cents - $discount['amount_cents'];
            }
            $package->save();

            if ($discount) {
                $discounts->record($package, $discount, $request->user());
            }
        });

        return back()->with('success', "Paquete «{$package->name}» registrado.");
    }

    /** Copia del plan en un paquete nuevo (sin guardar). */
    protected function sell(Patient $patient, PackagePlan $plan, string $purchasedOn): PatientPackage
    {
        $package = new PatientPackage([
            'package_plan_id' => $plan->id,
            'service_id' => $plan->service_id,
            'name' => $plan->name,
            'sessions_total' => $plan->sessions,
            'list_price_cents' => $plan->price_cents,
            'discount_cents' => 0,
            'total_cents' => $plan->price_cents,
            'purchased_on' => $purchasedOn,
            'expires_on' => $plan->validity_days ? now()->parse($purchasedOn)->addDays($plan->validity_days)->toDateString() : null,
        ]);
        $package->patient()->associate($patient);

        return $package;
    }

    public function use(Request $request, Patient $patient, PatientPackage $package): RedirectResponse
    {
        $validated = $request->validate([
            'used_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today', 'after_or_equal:'.$package->purchased_on->toDateString()],
            'note' => ['nullable', 'string', 'max:255'],
        ], attributes: ['used_on' => 'la fecha', 'note' => 'la nota']);

        DB::transaction(function () use ($package, $validated) {
            // Bloqueo: dos registros simultáneos no pueden pasar del total.
            $locked = PatientPackage::whereKey($package->id)->lockForUpdate()->firstOrFail();
            Gate::authorize('registerUsage', $locked);

            $usage = new PackageUsage($validated);
            $usage->package()->associate($locked);
            $usage->save();
        });

        return back()->with('success', 'Sesión descontada del paquete.');
    }

    public function revertUsage(Request $request, Patient $patient, PatientPackage $package, PackageUsage $usage): RedirectResponse
    {
        Gate::authorize('revertUsage', $package);
        abort_unless($usage->patient_package_id === $package->id, 404);

        if ($usage->isReverted()) {
            return back()->with('error', 'Esa sesión ya estaba revertida.');
        }

        $validated = $request->validate(['reason' => ['required', 'string', 'max:500']], attributes: ['reason' => 'el motivo']);

        $usage->forceFill(['reverted_at' => now(), 'reverted_by' => $request->user()->id, 'revert_reason' => $validated['reason']])->save();

        return back()->with('success', 'Sesión devuelta al paquete.');
    }

    public function extend(Request $request, Patient $patient, PatientPackage $package): RedirectResponse
    {
        Gate::authorize('extend', $package);

        $minimum = max(today()->toDateString(), $package->expires_on?->addDay()->toDateString() ?? today()->toDateString());
        $validated = $request->validate([
            'expires_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.$minimum],
            'reason' => ['required', 'string', 'max:500'],
        ], ['expires_on.after_or_equal' => 'La nueva fecha debe ser posterior al vencimiento actual y no anterior a hoy.'],
            ['expires_on' => 'el nuevo vencimiento', 'reason' => 'el motivo']);

        DB::transaction(function () use ($request, $package, $validated) {
            $package->extensions()->create([
                'previous_expires_on' => $package->expires_on?->toDateString(),
                'new_expires_on' => $validated['expires_on'],
                'reason' => $validated['reason'],
                'created_by' => $request->user()->id,
            ]);
            $package->expires_on = $validated['expires_on'];
            $package->save();
        });

        return back()->with('success', 'Vencimiento ampliado.');
    }

    public function cancel(Request $request, Patient $patient, PatientPackage $package): RedirectResponse
    {
        Gate::authorize('cancel', $package);

        $validated = $request->validate(['reason' => ['required', 'string', 'max:500']], attributes: ['reason' => 'el motivo']);

        if ($package->hasActivePayments()) {
            throw ValidationException::withMessages(['reason' => 'El paquete tiene pagos: anúlalos primero desde la pestaña Pagos.']);
        }

        $package->forceFill(['cancelled_at' => now(), 'cancelled_by' => $request->user()->id, 'cancel_reason' => $validated['reason']])->save();

        return back()->with('success', 'Paquete anulado.');
    }
}
