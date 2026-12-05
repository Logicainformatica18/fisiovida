<?php

namespace App\Models\Concerns;

use App\Models\PaymentAllocation;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * Cargo que se puede pagar (cita o paquete). Lo pagado solo cuenta pagos
 * vigentes (no anulados).
 *
 * @property-read int|string|null $paid_cents
 */
trait HasPayments
{
    /** Total a cobrar (0 si no se cobra). */
    abstract public function chargeCents(): int;

    public function allocations(): MorphMany
    {
        return $this->morphMany(PaymentAllocation::class, 'allocatable');
    }

    public function activeAllocations(): MorphMany
    {
        return $this->allocations()->whereHas('payment', fn (Builder $q) => $q->whereNull('voided_at'));
    }

    /** Carga lo pagado (evita N+1). */
    public function scopeWithPaid(Builder $query): void
    {
        $query->withSum(['allocations as paid_cents' => fn (Builder $q) => $q->whereHas('payment', fn (Builder $p) => $p->whereNull('voided_at'))], 'amount_cents');
    }

    public function paidCents(): int
    {
        if (array_key_exists('paid_cents', $this->attributes)) {
            return (int) $this->attributes['paid_cents'];
        }

        return (int) $this->activeAllocations()->sum('amount_cents');
    }

    public function balanceCents(): int
    {
        return max(0, $this->chargeCents() - $this->paidCents());
    }

    public function hasActivePayments(): bool
    {
        return $this->paidCents() > 0;
    }
}
