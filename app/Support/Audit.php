<?php

namespace App\Support;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;

/**
 * Escribe en audit_logs. Regla: solo nombres de campos y metadatos técnicos,
 * NUNCA valores de los registros (son datos de salud).
 */
class Audit
{
    public const EVENTS = [
        'created' => 'Creó',
        'updated' => 'Modificó',
        'deleted' => 'Eliminó',
        'restored' => 'Restauró',
        'viewed' => 'Consultó',
        'downloaded' => 'Descargó',
        'printed' => 'Imprimió',
        'login' => 'Inició sesión',
        'logout' => 'Cerró sesión',
        'login_failed' => 'Intento de acceso fallido',
    ];

    /** Nombres legibles de los tipos de registro (alias del morph map). */
    public const TYPES = [
        'user' => 'Usuario',
        'clinic_settings' => 'Datos de la clínica',
        'business_hour' => 'Horario de atención',
        'clinic_closure' => 'Feriado o cierre',
        'patient' => 'Paciente',
        'patient_consent' => 'Consentimiento',
        'consent_template' => 'Plantilla de consentimiento',
        'patient_background' => 'Antecedentes',
        'clinical_record' => 'Episodio clínico',
        'assessment' => 'Evaluación',
        'patient_media' => 'Foto o video',
        'progress_note' => 'Nota de evolución',
        'service' => 'Servicio',
        'package_plan' => 'Plan de paquete',
        'patient_package' => 'Paquete del paciente',
        'package_usage' => 'Sesión de paquete',
        'discount' => 'Descuento',
        'appointment' => 'Cita',
        'payment' => 'Pago',
    ];

    /**
     * @param  Model|string|null  $subject  Modelo afectado o alias de tipo (sin modelo concreto).
     * @param  list<string>  $fields
     * @param  array<string, scalar|null>  $meta
     */
    public static function record(
        string $event,
        Model|string|null $subject = null,
        array $fields = [],
        array $meta = [],
        ?int $userId = null,
    ): AuditLog {
        [$type, $id] = match (true) {
            $subject instanceof Model => [$subject->getMorphClass(), $subject->getKey()],
            is_string($subject) => [$subject, null],
            default => [null, null],
        };

        return AuditLog::create([
            'user_id' => $userId ?? auth()->id(),
            'event' => $event,
            'auditable_type' => $type,
            'auditable_id' => $id,
            'changed_fields' => $fields !== [] ? array_values($fields) : null,
            'meta' => $meta !== [] ? $meta : null,
            'ip_address' => app()->runningInConsole() && ! app()->runningUnitTests() ? null : request()->ip(),
        ]);
    }
}
