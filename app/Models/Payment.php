<?php

namespace App\Models;

use App\Casts\DateOnly;
use App\Enums\PaymentMethod;
use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasAuditColumns;
use Carbon\CarbonImmutable;
use Database\Factories\PaymentFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Pago de un paciente. Nunca se borra: se anula (voided_at) con motivo.
 *
 * @property CarbonImmutable $paid_on
 * @property PaymentMethod $method
 */
class Payment extends Model
{
    /** @use HasFactory<PaymentFactory> */
    use Auditable, HasAuditColumns, HasFactory;

    protected $fillable = ['paid_on', 'method', 'amount_cents', 'reference', 'notes'];

    protected function casts(): array
    {
        return [
            'paid_on' => DateOnly::class,
            'method' => PaymentMethod::class,
            'amount_cents' => 'integer',
            'number' => 'integer',
            'notes' => 'encrypted',
            'voided_at' => 'datetime',
        ];
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class)->withTrashed();
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(PaymentAllocation::class);
    }

    public function voider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'voided_by');
    }

    public function scopeActive(Builder $query): void
    {
        $query->whereNull('voided_at');
    }

    public function isVoided(): bool
    {
        return $this->voided_at !== null;
    }

    public function receiptNumber(): string
    {
        return 'R-'.str_pad((string) $this->number, 6, '0', STR_PAD_LEFT);
    }

    public function delete(): ?bool
    {
        throw new \LogicException('Los pagos no se borran: se anulan.');
    }
}
