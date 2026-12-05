<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class AuditLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'user_id', 'event', 'auditable_type', 'auditable_id', 'changed_fields', 'meta', 'ip_address',
    ];

    protected function casts(): array
    {
        return [
            'changed_fields' => 'array',
            'meta' => 'array',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // La auditoría es de solo escritura: no se modifica ni se borra desde la app.
        static::updating(fn () => throw new LogicException('El registro de auditoría no se puede modificar.'));
        static::deleting(fn () => throw new LogicException('El registro de auditoría no se puede borrar.'));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
