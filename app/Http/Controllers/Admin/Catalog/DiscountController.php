<?php

namespace App\Http\Controllers\Admin\Catalog;

use App\Enums\DiscountType;
use App\Http\Controllers\Controller;
use App\Models\Discount;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Descuentos predefinidos (solo admin). */
class DiscountController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('manage-catalog');

        Discount::create($this->validated($request));

        return back()->with('success', 'Descuento creado.');
    }

    public function update(Request $request, Discount $discount): RedirectResponse
    {
        Gate::authorize('manage-catalog');

        $discount->update($this->validated($request));

        return back()->with('success', 'Descuento actualizado.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'type' => ['required', Rule::enum(DiscountType::class)],
            'value' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:99999'],
            'valid_from' => ['required', 'date_format:Y-m-d'],
            'valid_until' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:valid_from'],
            'is_active' => ['boolean'],
        ], attributes: ['name' => 'el nombre', 'type' => 'el tipo', 'value' => 'el valor', 'valid_from' => 'el inicio', 'valid_until' => 'el fin']);

        if ($data['type'] === DiscountType::Porcentaje->value) {
            if (floor((float) $data['value']) != $data['value'] || $data['value'] > 100) {
                throw ValidationException::withMessages(['value' => 'El porcentaje debe ser un número entero entre 1 y 100.']);
            }
            $data['value'] = (int) $data['value'];
        } else {
            $data['value'] = Money::toCents($data['value']);
        }

        return $data;
    }
}
