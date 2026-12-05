<?php

namespace App\Models;

use App\Enums\BodySide;
use App\Enums\RomMode;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property BodySide $side
 * @property RomMode $mode
 * @property int $degrees
 */
class AssessmentRomMeasurement extends Model
{
    public $timestamps = false;

    protected $fillable = ['joint', 'movement', 'side', 'mode', 'degrees'];

    protected function casts(): array
    {
        return ['side' => BodySide::class, 'mode' => RomMode::class, 'degrees' => 'integer'];
    }

    public function assessment(): BelongsTo
    {
        return $this->belongsTo(Assessment::class);
    }
}
