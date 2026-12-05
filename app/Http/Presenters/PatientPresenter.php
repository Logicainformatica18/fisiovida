<?php

namespace App\Http\Presenters;

use App\Enums\DocumentType;
use App\Enums\GuardianRelationship;
use App\Enums\ReferralSource;
use App\Enums\Sex;
use App\Models\Patient;
use App\Models\PatientConsent;
use App\Support\PrivateFiles;

/** Datos de pacientes tal como los recibe la interfaz. */
class PatientPresenter
{
    /** Fila de la lista. */
    public static function row(Patient $patient): array
    {
        return [
            'id' => $patient->id,
            'code' => $patient->code,
            'full_name' => $patient->full_name,
            'sortable_name' => $patient->sortable_name,
            'document' => $patient->document_type->shortLabel().' '.$patient->document_number,
            'age' => $patient->age,
            'is_minor' => $patient->isMinor(),
            'phone' => $patient->phone ?: $patient->guardian_phone,
            'has_consent' => $patient->hasActiveConsent(),
            'deleted_at' => $patient->deleted_at?->toIso8601String(),
        ];
    }

    /** Cabecera de la ficha (compartida por todas las pestañas). */
    public static function header(Patient $patient): array
    {
        return [
            ...self::row($patient),
            'first_name' => $patient->first_name,
            'last_name' => $patient->last_name,
            'birth_date' => $patient->birth_date->toDateString(),
            'sex_label' => $patient->sex->label(),
            'has_guardian' => $patient->hasGuardian(),
            // Cumplió 18 y el consentimiento vigente lo firmó el apoderado.
            'should_resign' => ! $patient->isMinor()
                && $patient->currentConsent()?->signed_by?->value === 'apoderado',
        ];
    }

    /** Todos los datos personales (pestaña Datos y formulario de edición). */
    public static function detail(Patient $patient): array
    {
        return [
            'id' => $patient->id,
            'code' => $patient->code,
            'first_name' => $patient->first_name,
            'last_name' => $patient->last_name,
            'document_type' => $patient->document_type->value,
            'document_type_label' => $patient->document_type->label(),
            'document_number' => $patient->document_number,
            'birth_date' => $patient->birth_date->toDateString(),
            'age' => $patient->age,
            'sex' => $patient->sex->value,
            'sex_label' => $patient->sex->label(),
            'phone' => $patient->phone,
            'email' => $patient->email,
            'address' => $patient->address,
            'district' => $patient->district,
            'occupation' => $patient->occupation,
            'emergency_contact_name' => $patient->emergency_contact_name,
            'emergency_contact_phone' => $patient->emergency_contact_phone,
            'emergency_contact_relationship' => $patient->emergency_contact_relationship,
            'referral_source' => $patient->referral_source?->value,
            'referral_source_label' => $patient->referral_source?->label(),
            'referral_detail' => $patient->referral_detail,
            'notes' => $patient->notes,
            'guardian_name' => $patient->guardian_name,
            'guardian_document_type' => $patient->guardian_document_type?->value,
            'guardian_document_label' => $patient->guardian_document_type?->shortLabel(),
            'guardian_document_number' => $patient->guardian_document_number,
            'guardian_relationship' => $patient->guardian_relationship?->value,
            'guardian_relationship_label' => $patient->guardian_relationship?->label(),
            'guardian_phone' => $patient->guardian_phone,
            'created_at' => $patient->created_at?->toIso8601String(),
            'created_by' => $patient->creator?->name,
            'updated_at' => $patient->updated_at?->toIso8601String(),
            'updated_by' => $patient->editor?->name,
        ];
    }

    public static function consent(Patient $patient, PatientConsent $consent): array
    {
        return [
            'id' => $consent->id,
            'version' => $consent->template?->version,
            'accepted_at' => $consent->accepted_at->toIso8601String(),
            'signed_by' => $consent->signed_by->value,
            'signed_by_label' => $consent->signed_by->label(),
            'signer_name' => $consent->signer_name,
            'signer_document' => $consent->signer_document_type->shortLabel().' '.$consent->signer_document_number,
            'signer_relationship_label' => $consent->signer_relationship?->label(),
            'accepts_data_processing' => $consent->accepts_data_processing,
            'accepts_media' => $consent->accepts_media,
            'accepts_reminders' => $consent->accepts_reminders,
            'is_active' => $consent->isActive(),
            'revoked_at' => $consent->revoked_at?->toIso8601String(),
            'revoked_by' => $consent->revoker?->name,
            'revoked_reason' => $consent->revoked_reason,
            'registered_by' => $consent->creator?->name,
            'document' => $consent->hasDocument() ? [
                'url' => PrivateFiles::signedUrl('patients.consents.document', ['patient' => $patient->id, 'consent' => $consent->id]),
                'mime' => $consent->document_mime,
                'size' => $consent->document_size,
                'name' => $consent->document_original_name,
            ] : null,
        ];
    }

    /** Opciones de los selects del formulario. */
    public static function options(): array
    {
        return [
            'documentTypes' => DocumentType::options(),
            'sexes' => Sex::options(),
            'referralSources' => ReferralSource::options(),
            'guardianRelationships' => GuardianRelationship::options(),
        ];
    }
}
