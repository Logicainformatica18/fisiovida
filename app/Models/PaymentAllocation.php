<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/** Parte de un pago asignada a una cita o a un paquete. Inmutable. */
class PaymentAllocation extends Model
{
    protected $fillable = ['amount_cents'];

    protected function casts(): array
    {
        return ['amount_cents' => 'integer'];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new \LogicException('La asignación de un pago no se modifica.'));
        static::deleting(fn () => throw new \LogicException('La asignación de un pago no se borra.'));
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function allocatable(): MorphTo
    {
        return $this->morphTo();
    }
}
