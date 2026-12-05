<?php

namespace App\Models;

use App\Casts\DateOnly;
use App\Enums\DiscountType;
use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasAuditColumns;
use Carbon\CarbonImmutable;
use Database\Factories\DiscountFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Descuento predefinido por el admin.
 *
 * @property DiscountType $type
 * @property CarbonImmutable $valid_from
 * @property CarbonImmutable|null $valid_until
 */
class Discount extends Model
{
    /** @use HasFactory<DiscountFactory> */
    use Auditable, HasAuditColumns, HasFactory;

    protected $fillable = ['name', 'type', 'value', 'valid_from', 'valid_until', 'is_active'];

    protected function casts(): array
    {
        return [
            'type' => DiscountType::class,
            'value' => 'integer',
            'valid_from' => DateOnly::class,
            'valid_until' => DateOnly::class,
            'is_active' => 'boolean',
        ];
    }

    /** Activos y vigentes hoy (fecha de Lima). */
    public function scopeAvailable(Builder $query): void
    {
        $today = today()->toDateString();

        $query->where('is_active', true)
            ->where('valid_from', '<=', $today)
            ->where(fn (Builder $q) => $q->whereNull('valid_until')->orWhere('valid_until', '>=', $today));
    }

    public function isAvailable(): bool
    {
        return $this->is_active
            && $this->valid_from->lte(today())
            && ($this->valid_until === null || $this->valid_until->gte(today()));
    }

    public function describe(): string
    {
        return $this->type->describe($this->value);
    }
}
