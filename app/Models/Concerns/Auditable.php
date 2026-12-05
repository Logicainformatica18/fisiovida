<?php

namespace App\Models\Concerns;

use App\Support\Audit;

/**
 * Registra en audit_logs las altas, cambios, borrados y restauraciones del modelo,
 * guardando solo los NOMBRES de los campos modificados (nunca sus valores).
 */
trait Auditable
{
    /** Campos que no se consideran un cambio relevante. */
    protected static array $auditIgnored = [
        'created_at', 'updated_at', 'deleted_at', 'created_by', 'updated_by', 'remember_token',
    ];

    public static function bootAuditable(): void
    {
        static::created(function ($model) {
            Audit::record('created', $model, $model->auditableFields(array_keys($model->getAttributes())));
        });

        static::updated(function ($model) {
            $fields = $model->auditableFields(array_keys($model->getChanges()));

            if ($fields !== []) {
                Audit::record('updated', $model, $fields);
            }
        });

        static::deleted(function ($model) {
            Audit::record('deleted', $model);
        });

        if (method_exists(static::class, 'restored')) {
            static::restored(function ($model) {
                Audit::record('restored', $model);
            });
        }
    }

    /**
     * @param  list<string>  $fields
     * @return list<string>
     */
    protected function auditableFields(array $fields): array
    {
        return array_values(array_diff($fields, [...static::$auditIgnored, $this->getKeyName()]));
    }
}
