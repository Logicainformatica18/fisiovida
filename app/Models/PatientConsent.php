<?php

namespace App\Models;

use App\Enums\ConsentSigner;
use App\Enums\DocumentType;
use App\Enums\GuardianRelationship;
use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasAuditColumns;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Consentimiento de datos personales firmado por el paciente o su apoderado. */
class PatientConsent extends Model
{
    use Auditable, HasAuditColumns;

    protected $fillable = [
        'consent_template_id', 'accepted_at', 'signed_by',
        'signer_name', 'signer_document_type', 'signer_document_number', 'signer_relationship',
        'accepts_data_processing', 'accepts_media', 'accepts_reminders',
    ];

    protected function casts(): array
    {
        return [
            'accepted_at' => 'datetime',
            'revoked_at' => 'datetime',
            'signed_by' => ConsentSigner::class,
            'signer_document_type' => DocumentType::class,
            'signer_relationship' => GuardianRelationship::class,
            'accepts_data_processing' => 'boolean',
            'accepts_media' => 'boolean',
            'accepts_reminders' => 'boolean',
            'document_size' => 'integer',
            'document_original_name' => 'encrypted',
        ];
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class)->withTrashed();
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(ConsentTemplate::class, 'consent_template_id');
    }

    public function revoker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'revoked_by');
    }

    public function isRevoked(): bool
    {
        return $this->revoked_at !== null;
    }

    public function isActive(): bool
    {
        return ! $this->isRevoked() && $this->accepts_data_processing;
    }

    public function hasDocument(): bool
    {
        return $this->document_path !== null;
    }
}
