<?php

namespace App\Http\Controllers\Admin\Catalog;

use App\Enums\DiscountType;
use App\Http\Controllers\Controller;
use App\Http\Presenters\DiscountPresenter;
use App\Models\Discount;
use App\Models\DiscountApplication;
use App\Models\PackagePlan;
use App\Models\Service;
use App\Support\Audit;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/** Catálogo: servicios y planes de paquete (solo admin). */
class ServiceController extends Controller
{
    public function index(): Response
    {
        Gate::authorize('manage-catalog');

        return Inertia::render('admin/catalog/index', [
            'services' => Service::orderByDesc('is_active')->orderBy('name')->get()->map(fn (Service $s) => [
                'id' => $s->id,
                'name' => $s->name,
                'description' => $s->description,
                'duration_minutes' => $s->duration_minutes,
                'price_cents' => $s->price_cents,
                'price' => Money::toDecimal($s->price_cents),
                'color' => $s->color,
                'is_active' => $s->is_active,
            ]),
            'plans' => PackagePlan::with('service:id,name')->orderByDesc('is_active')->orderBy('name')->get()->map(fn (PackagePlan $p) => [
                'id' => $p->id,
                'name' => $p->name,
                'service_id' => $p->service_id,
                'service' => $p->service?->name,
                'sessions' => $p->sessions,
                'price_cents' => $p->price_cents,
                'price' => Money::toDecimal($p->price_cents),
                'validity_days' => $p->validity_days,
                'is_active' => $p->is_active,
            ]),
            'discounts' => Discount::orderByDesc('is_active')->orderBy('name')->get()->map(fn (Discount $d) => [
                'id' => $d->id,
                'name' => $d->name,
                'type' => $d->type->value,
                'value' => $d->type === DiscountType::Porcentaje ? (string) $d->value : Money::toDecimal($d->value),
                'description' => $d->describe(),
                'valid_from' => $d->valid_from->toDateString(),
                'valid_until' => $d->valid_until?->toDateString(),
                'is_active' => $d->is_active,
                'is_available' => $d->isAvailable(),
            ]),
            'discountTypes' => DiscountType::options(),
            'recentDiscounts' => DiscountApplication::with('applier:id,name')->latest('id')->limit(20)->get()
                ->map(fn (DiscountApplication $a) => [
                    ...DiscountPresenter::application($a),
                    'target' => Audit::TYPES[$a->discountable_type] ?? $a->discountable_type,
                ]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('manage-catalog');

        Service::create($this->validated($request));

        return back()->with('success', 'Servicio creado.');
    }

    public function update(Request $request, Service $service): RedirectResponse
    {
        Gate::authorize('manage-catalog');

        $service->update($this->validated($request));

        return back()->with('success', 'Servicio actualizado.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
            'duration_minutes' => ['required', 'integer', 'min:5', 'max:480'],
            'price' => ['required', ...Money::rule()],
            'color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'is_active' => ['boolean'],
        ], attributes: ['name' => 'el nombre', 'duration_minutes' => 'la duración', 'price' => 'el precio', 'color' => 'el color']);

        $data['price_cents'] = Money::toCents($data['price']);
        unset($data['price']);

        return $data;
    }
}
