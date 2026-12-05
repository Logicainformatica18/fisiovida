<?php

namespace App\Services;

use App\Enums\DiscountType;
use App\Models\Discount;
use App\Models\DiscountApplication;
use App\Models\User;
use App\Support\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Valida y aplica descuentos. Predefinidos: cualquier rol, si están vigentes.
 * Manuales: solo el admin, con motivo.
 */
class DiscountService
{
    /** Reglas de los campos de descuento de un formulario (todos opcionales). */
    public static function rules(): array
    {
        return [
            'discount_id' => ['nullable', 'integer', 'exists:discounts,id'],
            'manual_discount_type' => ['nullable', Rule::enum(DiscountType::class), 'prohibits:discount_id'],
            'manual_discount_value' => ['nullable', 'required_with:manual_discount_type', 'numeric', 'decimal:0,2', 'min:0.01', 'max:99999'],
            'discount_reason' => ['nullable', 'required_with:manual_discount_type', 'string', 'max:500'],
        ];
    }

    public static function attributes(): array
    {
        return [
            'discount_id' => 'el descuento',
            'manual_discount_type' => 'el tipo de descuento',
            'manual_discount_value' => 'el valor del descuento',
            'discount_reason' => 'el motivo del descuento',
        ];
    }

    /**
     * Calcula el descuento pedido (sin guardar). Devuelve null si no se pidió ninguno.
     *
     * @return array{discount_id: int|null, name: string, type: DiscountType, value: int, base_cents: int, amount_cents: int, reason: string|null}|null
     */
    public function resolve(array $input, int $baseCents, User $user): ?array
    {
        if (! empty($input['discount_id'])) {
            $discount = Discount::findOrFail($input['discount_id']);
            if (! $discount->isAvailable()) {
                throw ValidationException::withMessages(['discount_id' => 'Ese descuento no está vigente.']);
            }

            return [
                'discount_id' => $discount->id,
                'name' => $discount->name,
                'type' => $discount->type,
                'value' => $discount->value,
                'base_cents' => $baseCents,
                'amount_cents' => $discount->type->amountFor($discount->value, $baseCents),
                'reason' => $input['discount_reason'] ?? null,
            ];
        }

        if (! empty($input['manual_discount_type'])) {
            if (! $user->isAdmin()) {
                throw ValidationException::withMessages(['manual_discount_type' => 'Solo el administrador puede aplicar descuentos manuales.']);
            }

            $type = DiscountType::from($input['manual_discount_type']);
            $value = $type === DiscountType::Porcentaje
                ? (int) round((float) $input['manual_discount_value'])
                : Money::toCents($input['manual_discount_value']);

            if ($type === DiscountType::Porcentaje && ($value < 1 || $value > 100)) {
                throw ValidationException::withMessages(['manual_discount_value' => 'El porcentaje debe estar entre 1 y 100.']);
            }

            return [
                'discount_id' => null,
                'name' => 'Descuento manual',
                'type' => $type,
                'value' => $value,
                'base_cents' => $baseCents,
                'amount_cents' => $type->amountFor($value, $baseCents),
                'reason' => $input['discount_reason'],
            ];
        }

        return null;
    }

    /** Guarda el registro del descuento aplicado. */
    public function record(Model $discountable, array $resolved, User $user): DiscountApplication
    {
        $application = new DiscountApplication([...$resolved, 'applied_by' => $user->id]);
        $application->discountable()->associate($discountable);
        $application->save();

        return $application;
    }
}
