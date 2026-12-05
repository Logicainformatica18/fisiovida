<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasAuditColumns;
use App\Support\ClinicSettings;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Texto del consentimiento, versionado. Una versión con firmas no se modifica:
 * los cambios se publican como una versión nueva.
 */
class ConsentTemplate extends Model
{
    use Auditable, HasAuditColumns;

    public const BLANK = '__________';

    protected $fillable = ['version', 'title', 'body', 'is_current', 'published_at'];

    protected function casts(): array
    {
        return [
            'is_current' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    public static function current(): ?self
    {
        return static::query()->where('is_current', true)->latest('id')->first();
    }

    public function consents(): HasMany
    {
        return $this->hasMany(PatientConsent::class);
    }

    public function isLocked(): bool
    {
        return $this->consents()->exists();
    }

    /** Marcadores disponibles en el texto. */
    public const PLACEHOLDERS = [
        'clinica' => 'Nombre de la clínica',
        'ruc' => 'RUC',
        'direccion' => 'Dirección',
        'telefono' => 'Teléfono',
        'email' => 'Correo',
        'registro_anpd' => 'N.° de inscripción ante la ANPD',
    ];

    /** Reemplaza los marcadores con los datos de la clínica. */
    public function renderBody(): string
    {
        $settings = ClinicSettings::all();

        $values = [
            'clinica' => $settings['clinic_name'],
            'ruc' => $settings['ruc'],
            'direccion' => $settings['address'],
            'telefono' => $settings['phone'],
            'email' => $settings['email'],
            'registro_anpd' => $settings['anpd_registration'] ?: '[en trámite]',
        ];

        return preg_replace_callback('/\{\{\s*([a-z_]+)\s*\}\}/', function (array $m) use ($values) {
            if (! array_key_exists($m[1], $values)) {
                return $m[0];
            }

            return filled($values[$m[1]]) ? (string) $values[$m[1]] : self::BLANK;
        }, $this->body);
    }
}
