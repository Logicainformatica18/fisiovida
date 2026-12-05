<?php

namespace App\Http\Presenters;

use App\Models\Discount;
use App\Models\DiscountApplication;

class DiscountPresenter
{
    /** Descuentos vigentes para elegir en un formulario. */
    public static function available(): array
    {
        return Discount::available()->orderBy('name')->get()->map(fn (Discount $d) => [
            'value' => (string) $d->id,
            'label' => "{$d->name} ({$d->describe()})",
            'type' => $d->type->value,
            'amount' => $d->value,
        ])->all();
    }

    public static function application(?DiscountApplication $a): ?array
    {
        if (! $a) {
            return null;
        }

        return [
            'name' => $a->name,
            'description' => $a->type->describe($a->value),
            'amount_cents' => $a->amount_cents,
            'is_manual' => $a->isManual(),
            'reason' => $a->reason,
            'applied_by' => $a->applier?->name,
            'applied_at' => $a->created_at?->toIso8601String(),
        ];
    }
}
