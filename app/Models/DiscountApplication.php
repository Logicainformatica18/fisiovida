<?php

namespace App\Models;

use App\Enums\DiscountType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/** Descuento aplicado a una venta o cargo: qué, cuánto, quién y por qué. Inmutable. */
class DiscountApplication extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['discount_id', 'name', 'type', 'value', 'base_cents', 'amount_cents', 'reason', 'applied_by'];

    protected function casts(): array
    {
        return ['type' => DiscountType::class, 'value' => 'integer', 'base_cents' => 'integer', 'amount_cents' => 'integer'];
    }

    protected static function booted(): void
    {
        static::updating(fn () => false);
    }

    public function discountable(): MorphTo
    {
        return $this->morphTo();
    }

    public function discount(): BelongsTo
    {
        return $this->belongsTo(Discount::class);
    }

    public function applier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'applied_by');
    }

    public function isManual(): bool
    {
        return $this->discount_id === null;
    }
}
