<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasAuditColumns;
use Database\Factories\PackagePlanFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Plan de paquete del catálogo: N sesiones de un servicio a un precio total. */
class PackagePlan extends Model
{
    /** @use HasFactory<PackagePlanFactory> */
    use Auditable, HasAuditColumns, HasFactory;

    protected $fillable = ['service_id', 'name', 'sessions', 'price_cents', 'validity_days', 'is_active'];

    protected function casts(): array
    {
        return ['sessions' => 'integer', 'price_cents' => 'integer', 'validity_days' => 'integer', 'is_active' => 'boolean'];
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }
}
