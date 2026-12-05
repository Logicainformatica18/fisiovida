<?php

namespace App\Models;

use App\Enums\BodySide;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property BodySide $side
 * @property int $grade
 */
class AssessmentStrengthMeasurement extends Model
{
    public $timestamps = false;

    protected $fillable = ['muscle_group', 'side', 'grade'];

    protected function casts(): array
    {
        return ['side' => BodySide::class, 'grade' => 'integer'];
    }

    public function assessment(): BelongsTo
    {
        return $this->belongsTo(Assessment::class);
    }
}
