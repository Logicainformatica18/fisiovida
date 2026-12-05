<?php

namespace App\Models;

use App\Casts\DateOnly;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Ampliación del vencimiento de un paquete (solo admin, con motivo). */
class PackageExtension extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['previous_expires_on', 'new_expires_on', 'reason', 'created_by'];

    protected function casts(): array
    {
        return ['previous_expires_on' => DateOnly::class, 'new_expires_on' => DateOnly::class];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
