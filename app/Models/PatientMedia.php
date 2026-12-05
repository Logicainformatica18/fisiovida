<?php

namespace App\Models;

use App\Casts\DateOnly;
use App\Enums\MediaKind;
use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasAuditColumns;
use Carbon\CarbonImmutable;
use Database\Factories\PatientMediaFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Foto o video del paciente.
 *
 * @property MediaKind $kind
 * @property CarbonImmutable $taken_on
 */
class PatientMedia extends Model
{
    /** @use HasFactory<PatientMediaFactory> */
    use Auditable, HasAuditColumns, HasFactory, SoftDeletes;

    public const THUMB_PENDING = 'pending';

    public const THUMB_READY = 'ready';

    public const THUMB_FAILED = 'failed';

    public const THUMB_NONE = 'none';

    protected $table = 'patient_media';

    protected $fillable = ['clinical_record_id', 'description', 'taken_on'];

    protected function casts(): array
    {
        return [
            'kind' => MediaKind::class,
            'taken_on' => DateOnly::class,
            'size' => 'integer',
            'width' => 'integer',
            'height' => 'integer',
            'original_name' => 'encrypted',
            'description' => 'encrypted',
        ];
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class)->withTrashed();
    }

    public function clinicalRecord(): BelongsTo
    {
        return $this->belongsTo(ClinicalRecord::class);
    }

    public function isImage(): bool
    {
        return $this->kind === MediaKind::Image;
    }

    public function hasThumbnail(): bool
    {
        return $this->thumbnail_status === self::THUMB_READY && $this->thumbnail_path !== null;
    }

    /** Nombre de descarga sin datos del paciente: foto-HC-000001-15.jpg */
    public function downloadName(): string
    {
        $extension = pathinfo($this->path, PATHINFO_EXTENSION);
        $prefix = $this->isImage() ? 'foto' : 'video';

        return "{$prefix}-{$this->patient->code}-{$this->id}.{$extension}";
    }
}
