<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/** Valor anterior (cifrado) de un campo clínico. Solo se crean, nunca se editan. */
class ClinicalRevision extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['field', 'old_value', 'changed_by'];

    protected function casts(): array
    {
        return ['old_value' => 'encrypted'];
    }

    protected static function booted(): void
    {
        static::updating(fn () => false);
    }

    public function revisable(): MorphTo
    {
        return $this->morphTo();
    }

    public function changer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
