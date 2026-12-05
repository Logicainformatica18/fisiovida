<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasAuditColumns;
use Database\Factories\ServiceFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/** Servicio del catálogo (sesión de fisioterapia, evaluación, etc.). */
class Service extends Model
{
    /** @use HasFactory<ServiceFactory> */
    use Auditable, HasAuditColumns, HasFactory;

    protected $fillable = ['name', 'description', 'duration_minutes', 'price_cents', 'color', 'is_active'];

    protected function casts(): array
    {
        return ['duration_minutes' => 'integer', 'price_cents' => 'integer', 'is_active' => 'boolean'];
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }
}
