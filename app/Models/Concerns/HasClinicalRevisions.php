<?php

namespace App\Models\Concerns;

use App\Models\ClinicalRevision;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * Guarda en clinical_revisions (cifrado) el valor anterior de cada campo clínico
 * que cambia. El modelo indica qué campos con revisableFields().
 */
trait HasClinicalRevisions
{
    /** @return list<string> */
    abstract public function revisableFields(): array;

    public static function bootHasClinicalRevisions(): void
    {
        static::updated(function ($model) {
            $changed = array_intersect(array_keys($model->getChanges()), $model->revisableFields());

            foreach ($changed as $field) {
                $model->recordRevision($field, $model->getOriginal($field));
            }
        });
    }

    public function revisions(): MorphMany
    {
        return $this->morphMany(ClinicalRevision::class, 'revisable')->latest('id');
    }

    /** Registra un valor anterior (texto o, para mediciones, un arreglo que se guarda como JSON). */
    public function recordRevision(string $field, mixed $oldValue): void
    {
        $this->revisions()->create([
            'field' => $field,
            'old_value' => match (true) {
                is_array($oldValue) => json_encode($oldValue, JSON_UNESCAPED_UNICODE),
                $oldValue === null => null,
                default => (string) $oldValue,
            },
            'changed_by' => auth()->id(),
        ]);
    }
}
