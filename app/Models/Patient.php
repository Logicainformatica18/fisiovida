<?php

namespace App\Models;

use App\Casts\DateOnly;
use App\Enums\DocumentType;
use App\Enums\GuardianRelationship;
use App\Enums\ReferralSource;
use App\Enums\Sex;
use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasAuditColumns;
use Carbon\CarbonImmutable;
use Database\Factories\PatientFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property string|null $code
 * @property DocumentType $document_type
 * @property CarbonImmutable $birth_date
 * @property Sex $sex
 * @property-read int $age
 */
class Patient extends Model
{
    /** @use HasFactory<PatientFactory> */
    use Auditable, HasAuditColumns, HasFactory, SoftDeletes;

    public const ADULT_AGE = 18;

    protected $fillable = [
        'first_name', 'last_name', 'document_type', 'document_number', 'birth_date', 'sex',
        'phone', 'email', 'address', 'district', 'occupation',
        'emergency_contact_name', 'emergency_contact_phone', 'emergency_contact_relationship',
        'referral_source', 'referral_detail', 'notes',
        'guardian_name', 'guardian_document_type', 'guardian_document_number', 'guardian_relationship', 'guardian_phone',
    ];

    protected function casts(): array
    {
        return [
            'document_type' => DocumentType::class,
            'birth_date' => DateOnly::class,
            'sex' => Sex::class,
            'referral_source' => ReferralSource::class,
            'guardian_document_type' => DocumentType::class,
            'guardian_relationship' => GuardianRelationship::class,
            'notes' => 'encrypted',
        ];
    }

    protected static function booted(): void
    {
        // N.° de historia correlativo a partir del id: HC-000001.
        static::created(function (Patient $patient) {
            $patient->code = sprintf('HC-%06d', $patient->id);
            $patient->saveQuietly();
        });
    }

    public function getFullNameAttribute(): string
    {
        return trim("{$this->first_name} {$this->last_name}");
    }

    /** "Apellidos, Nombres" para listados ordenados. */
    public function getSortableNameAttribute(): string
    {
        return "{$this->last_name}, {$this->first_name}";
    }

    public function getAgeAttribute(): int
    {
        return self::ageFrom($this->birth_date);
    }

    public static function ageFrom(CarbonImmutable|string $birthDate): int
    {
        return (int) CarbonImmutable::parse($birthDate)->startOfDay()->diffInYears(today(), absolute: true);
    }

    public function isMinor(): bool
    {
        return $this->age < self::ADULT_AGE;
    }

    public function hasGuardian(): bool
    {
        return filled($this->guardian_name);
    }

    public function background(): HasOne
    {
        return $this->hasOne(PatientBackground::class);
    }

    /** Episodios clínicos (historia clínica), del más reciente al más antiguo. */
    public function clinicalRecords(): HasMany
    {
        return $this->hasMany(ClinicalRecord::class);
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    public function packages(): HasMany
    {
        return $this->hasMany(PatientPackage::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function media(): HasMany
    {
        return $this->hasMany(PatientMedia::class);
    }

    public function consents(): HasMany
    {
        return $this->hasMany(PatientConsent::class)->latest('id');
    }

    /** El último consentimiento registrado (vigente si no está revocado). */
    public function latestConsent(): HasOne
    {
        return $this->hasOne(PatientConsent::class)->latestOfMany();
    }

    public function currentConsent(): ?PatientConsent
    {
        $consent = $this->latestConsent;

        return $consent && $consent->isActive() ? $consent : null;
    }

    public function hasActiveConsent(): bool
    {
        return $this->currentConsent() !== null;
    }

    /** Requisito para subir fotos y videos (Módulo 9). */
    public function hasMediaConsent(): bool
    {
        return (bool) $this->currentConsent()?->accepts_media;
    }

    /**
     * Busca por nombres, apellidos, documento, teléfono o N.° de historia.
     * Cada palabra debe coincidir con alguno de esos campos.
     */
    public function scopeSearch(Builder $query, ?string $term): void
    {
        $words = preg_split('/\s+/', trim((string) $term), -1, PREG_SPLIT_NO_EMPTY);

        foreach (array_slice($words, 0, 5) as $word) {
            $like = '%'.addcslashes($word, '%_\\').'%';
            $query->where(fn (Builder $q) => $q
                ->where('first_name', 'like', $like)
                ->orWhere('last_name', 'like', $like)
                ->orWhere('document_number', 'like', $like)
                ->orWhere('phone', 'like', $like)
                ->orWhere('code', 'like', $like));
        }
    }

    /** minor | adult | senior (60+). */
    public function scopeAgeGroup(Builder $query, string $group): void
    {
        $adultSince = today()->subYears(self::ADULT_AGE)->toDateString();
        $seniorSince = today()->subYears(60)->toDateString();

        match ($group) {
            'minor' => $query->where('birth_date', '>', $adultSince),
            'adult' => $query->where('birth_date', '<=', $adultSince),
            'senior' => $query->where('birth_date', '<=', $seniorSince),
            default => null,
        };
    }

    /** Pacientes cuyo último consentimiento está (o no) vigente. */
    public function scopeWithActiveConsent(Builder $query, bool $active = true): void
    {
        $method = $active ? 'whereHas' : 'whereDoesntHave';

        $query->{$method}('latestConsent', fn (Builder $q) => $q->whereNull('revoked_at'));
    }
}
