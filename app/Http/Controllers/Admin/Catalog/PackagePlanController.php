<?php

namespace App\Http\Controllers\Admin\Catalog;

use App\Http\Controllers\Controller;
use App\Models\PackagePlan;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** Planes de paquete del catálogo (solo admin). */
class PackagePlanController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('manage-catalog');

        PackagePlan::create($this->validated($request));

        return back()->with('success', 'Paquete creado.');
    }

    public function update(Request $request, PackagePlan $plan): RedirectResponse
    {
        Gate::authorize('manage-catalog');

        $plan->update($this->validated($request));

        return back()->with('success', 'Paquete actualizado.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'service_id' => ['required', 'integer', 'exists:services,id'],
            'sessions' => ['required', 'integer', 'min:1', 'max:100'],
            'price' => ['required', ...Money::rule()],
            'validity_days' => ['nullable', 'integer', 'min:1', 'max:730'],
            'is_active' => ['boolean'],
        ], attributes: ['name' => 'el nombre', 'service_id' => 'el servicio', 'sessions' => 'las sesiones', 'price' => 'el precio', 'validity_days' => 'la vigencia']);

        $data['price_cents'] = Money::toCents($data['price']);
        unset($data['price']);

        return $data;
    }
}
