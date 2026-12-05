<?php

namespace App\Http\Requests;

use App\Enums\DocumentType;
use App\Enums\GuardianRelationship;
use App\Enums\ReferralSource;
use App\Enums\Sex;
use App\Models\Patient;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use Throwable;

/** Alta y edición de pacientes (datos personales). */
class PatientRequest extends FormRequest
{
    private const PHONE = 'regex:/^[0-9+\-\s()]{6,20}$/';

    public function authorize(): bool
    {
        $patient = $this->patient();

        return $patient
            ? $this->user()->can('update', $patient)
            : $this->user()->can('create', Patient::class);
    }

    protected function prepareForValidation(): void
    {
        $normalizeDoc = fn ($v) => $v === null ? null : strtoupper(preg_replace('/[\s.\-]/', '', (string) $v));

        $this->merge([
            'document_number' => $normalizeDoc($this->input('document_number')),
            'guardian_document_number' => $normalizeDoc($this->input('guardian_document_number')),
            'email' => $this->filled('email') ? mb_strtolower(trim((string) $this->input('email'))) : null,
        ]);
    }

    /** ¿La fecha de nacimiento enviada corresponde a un menor de edad? */
    public function isMinor(): bool
    {
        try {
            $birth = CarbonImmutable::createFromFormat('!Y-m-d', (string) $this->input('birth_date'));
        } catch (Throwable) {
            return false;
        }

        return $birth !== false && $birth->isPast() && Patient::ageFrom($birth) < Patient::ADULT_AGE;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $minor = $this->isMinor();
        $guardian = $minor ? 'required' : 'nullable';

        return [
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:150'],
            'document_type' => ['required', Rule::enum(DocumentType::class)],
            'document_number' => ['required', 'string', 'max:20'],
            'birth_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today', 'after:'.today()->subYears(120)->toDateString()],
            'sex' => ['required', Rule::enum(Sex::class)],

            // Si es menor basta con el teléfono del apoderado.
            'phone' => [$minor ? 'nullable' : 'required', 'string', self::PHONE],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'district' => ['nullable', 'string', 'max:80'],
            'occupation' => ['nullable', 'string', 'max:120'],

            'emergency_contact_name' => ['nullable', 'string', 'max:150'],
            'emergency_contact_phone' => ['nullable', 'string', self::PHONE],
            'emergency_contact_relationship' => ['nullable', 'string', 'max:60'],

            'referral_source' => ['nullable', Rule::enum(ReferralSource::class)],
            'referral_detail' => ['nullable', 'string', 'max:150'],
            'notes' => ['nullable', 'string', 'max:5000'],

            'guardian_name' => [$guardian, 'string', 'max:150'],
            'guardian_document_type' => [$guardian, Rule::enum(DocumentType::class)],
            'guardian_document_number' => [$guardian, 'string', 'max:20'],
            'guardian_relationship' => [$guardian, Rule::enum(GuardianRelationship::class)],
            'guardian_phone' => [$guardian, 'string', self::PHONE],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty() && $validator->errors()->has('document_type')) {
                return;
            }

            $this->validateDocument($validator, 'document_type', 'document_number');
            $this->validateDocument($validator, 'guardian_document_type', 'guardian_document_number');

            if (! $validator->errors()->has('document_number')) {
                $this->validateUniqueDocument($validator);
            }
        }];
    }

    private function validateDocument(Validator $validator, string $typeField, string $numberField): void
    {
        $type = DocumentType::tryFrom((string) $this->input($typeField));
        $number = (string) $this->input($numberField);

        if ($type && $number !== '' && ! preg_match($type->pattern(), $number)) {
            $validator->errors()->add($numberField, $type->formatHint());
        }
    }

    /** Único por tipo y número, también frente a pacientes eliminados. */
    private function validateUniqueDocument(Validator $validator): void
    {
        $existing = Patient::withTrashed()
            ->where('document_type', $this->input('document_type'))
            ->where('document_number', $this->input('document_number'))
            ->when($this->patient(), fn ($q, Patient $p) => $q->whereKeyNot($p->getKey()))
            ->first();

        if (! $existing) {
            return;
        }

        $validator->errors()->add('document_number', $existing->trashed()
            ? "Ese documento pertenece al paciente eliminado {$existing->code}. Un administrador puede restaurarlo."
            : "Ya existe un paciente con ese documento ({$existing->code}).");
    }

    public function attributes(): array
    {
        return [
            'first_name' => 'los nombres',
            'last_name' => 'los apellidos',
            'document_type' => 'el tipo de documento',
            'document_number' => 'el número de documento',
            'birth_date' => 'la fecha de nacimiento',
            'sex' => 'el sexo',
            'address' => 'la dirección',
            'district' => 'el distrito',
            'occupation' => 'la ocupación',
            'emergency_contact_name' => 'el nombre del contacto de emergencia',
            'emergency_contact_phone' => 'el teléfono del contacto de emergencia',
            'emergency_contact_relationship' => 'el parentesco del contacto de emergencia',
            'referral_source' => 'cómo nos conoció',
            'referral_detail' => 'el detalle',
            'notes' => 'las observaciones',
            'guardian_name' => 'el nombre del apoderado',
            'guardian_document_type' => 'el tipo de documento del apoderado',
            'guardian_document_number' => 'el documento del apoderado',
            'guardian_relationship' => 'el parentesco del apoderado',
            'guardian_phone' => 'el teléfono del apoderado',
        ];
    }

    public function messages(): array
    {
        return [
            'birth_date.after' => 'La fecha de nacimiento no es válida.',
            'birth_date.before_or_equal' => 'La fecha de nacimiento no puede ser futura.',
            '*.regex' => 'El formato de :attribute no es válido.',
            'guardian_name.required' => 'Para menores de edad, :attribute es obligatorio.',
            'guardian_document_type.required' => 'Para menores de edad, :attribute es obligatorio.',
            'guardian_document_number.required' => 'Para menores de edad, :attribute es obligatorio.',
            'guardian_relationship.required' => 'Para menores de edad, :attribute es obligatorio.',
            'guardian_phone.required' => 'Para menores de edad, :attribute es obligatorio.',
        ];
    }

    private function patient(): ?Patient
    {
        $patient = $this->route('patient');

        return $patient instanceof Patient ? $patient : null;
    }
}
