<?php

namespace App\Models;

use App\Casts\DateOnly;
use App\Enums\PackageStatus;
use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasAuditColumns;
use App\Models\Concerns\HasPayments;
use Carbon\CarbonImmutable;
use Database\Factories\PatientPackageFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;

/**
 * Paquete vendido a un paciente (copia del plan al momento de la venta).
 *
 * @property CarbonImmutable $purchased_on
 * @property CarbonImmutable|null $expires_on
 * @property int $sessions_total
 * @property-read int|null $used_sessions_count
 */
class PatientPackage extends Model
{
    /** @use HasFactory<PatientPackageFactory> */
    use Auditable, HasAuditColumns, HasFactory, HasPayments;

    protected $fillable = ['package_plan_id', 'service_id', 'name', 'sessions_total', 'list_price_cents', 'discount_cents', 'total_cents', 'purchased_on', 'expires_on'];

    protected function casts(): array
    {
        return [
            'purchased_on' => DateOnly::class,
            'expires_on' => DateOnly::class,
            'cancelled_at' => 'datetime',
            'sessions_total' => 'integer',
            'list_price_cents' => 'integer',
            'discount_cents' => 'integer',
            'total_cents' => 'integer',
        ];
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class)->withTrashed();
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(PackagePlan::class, 'package_plan_id');
    }

    /** Consumos vigentes (sin revertir). */
    public function usages(): HasMany
    {
        return $this->hasMany(PackageUsage::class)->whereNull('reverted_at');
    }

    public function allUsages(): HasMany
    {
        return $this->hasMany(PackageUsage::class);
    }

    public function discountApplication(): MorphOne
    {
        return $this->morphOne(DiscountApplication::class, 'discountable');
    }

    public function extensions(): HasMany
    {
        return $this->hasMany(PackageExtension::class);
    }

    /** Carga el conteo de sesiones usadas (evita N+1). */
    public function scopeWithUsage(Builder $query): void
    {
        $query->withCount(['usages as used_sessions_count']);
    }

    public function usedSessions(): int
    {
        return $this->used_sessions_count ?? $this->usages()->count();
    }

    public function remainingSessions(): int
    {
        return max(0, $this->sessions_total - $this->usedSessions());
    }

    public function status(): PackageStatus
    {
        return match (true) {
            $this->cancelled_at !== null => PackageStatus::Anulado,
            $this->remainingSessions() === 0 => PackageStatus::Agotado,
            $this->expires_on !== null && $this->expires_on->lt(today()) => PackageStatus::Vencido,
            default => PackageStatus::Activo,
        };
    }

    /** Lo que se cobra: el total de la venta; un paquete anulado no se cobra. */
    public function chargeCents(): int
    {
        return $this->cancelled_at === null ? $this->total_cents : 0;
    }

    public function isUsable(): bool
    {
        return $this->status() === PackageStatus::Activo;
    }
}
