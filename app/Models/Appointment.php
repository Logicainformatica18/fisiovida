<?php

namespace App\Models;

use App\Enums\AppointmentStatus;
use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasAuditColumns;
use App\Models\Concerns\HasPayments;
use Carbon\CarbonImmutable;
use Database\Factories\AppointmentFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphOne;

/**
 * Cita de la agenda.
 *
 * @property AppointmentStatus $status
 * @property CarbonImmutable $starts_at
 * @property CarbonImmutable $ends_at
 */
class Appointment extends Model
{
    /** @use HasFactory<AppointmentFactory> */
    use Auditable, HasAuditColumns, HasFactory, HasPayments;

    protected $fillable = ['patient_id', 'professional_id', 'service_id', 'patient_package_id', 'starts_at', 'ends_at', 'price_cents', 'notes'];

    protected function casts(): array
    {
        return [
            'status' => AppointmentStatus::class,
            'starts_at' => 'immutable_datetime',
            'ends_at' => 'immutable_datetime',
            'cancelled_at' => 'datetime',
            'price_cents' => 'integer',
            'discount_cents' => 'integer',
            'notes' => 'encrypted',
        ];
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class)->withTrashed();
    }

    public function professional(): BelongsTo
    {
        return $this->belongsTo(User::class, 'professional_id');
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(PatientPackage::class, 'patient_package_id');
    }

    /** Sesión de paquete consumida por esta cita (si está vigente). */
    public function packageUsage(): HasOne
    {
        return $this->hasOne(PackageUsage::class)->whereNull('reverted_at');
    }

    public function discountApplication(): MorphOne
    {
        return $this->morphOne(DiscountApplication::class, 'discountable');
    }

    /** Lo que se cobra: precio − descuento; no asistió y cancelada no se cobran. */
    public function chargeCents(): int
    {
        return $this->status->isChargeable() ? max(0, $this->price_cents - $this->discount_cents) : 0;
    }

    /** Citas que ocupan horario y se cruzan con [start, end). */
    public function scopeOverlapping(Builder $query, CarbonImmutable $start, CarbonImmutable $end): void
    {
        $query->where('status', '!=', AppointmentStatus::Cancelada->value)
            ->where('starts_at', '<', $end->format('Y-m-d H:i:s'))
            ->where('ends_at', '>', $start->format('Y-m-d H:i:s'));
    }

    public function scopeBetween(Builder $query, CarbonImmutable $from, CarbonImmutable $to): void
    {
        $query->where('starts_at', '>=', $from->format('Y-m-d H:i:s'))->where('starts_at', '<', $to->format('Y-m-d H:i:s'));
    }

    public function durationMinutes(): int
    {
        return (int) $this->starts_at->diffInMinutes($this->ends_at);
    }
}
