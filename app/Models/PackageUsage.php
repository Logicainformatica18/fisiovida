<?php

namespace App\Models;

use App\Casts\DateOnly;
use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasAuditColumns;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Sesión consumida de un paquete. Se revierte (no se borra).
 *
 * @property CarbonImmutable $used_on
 */
class PackageUsage extends Model
{
    use Auditable, HasAuditColumns;

    protected $fillable = ['used_on', 'note'];

    protected function casts(): array
    {
        return ['used_on' => DateOnly::class, 'reverted_at' => 'datetime'];
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(PatientPackage::class, 'patient_package_id');
    }

    public function isReverted(): bool
    {
        return $this->reverted_at !== null;
    }
}
