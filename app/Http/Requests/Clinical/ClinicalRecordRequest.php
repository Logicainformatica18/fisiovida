<?php

namespace App\Http\Requests\Clinical;

use App\Models\ClinicalRecord;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Alta y edición de un episodio clínico. */
class ClinicalRecordRequest extends FormRequest
{
    public function authorize(): bool
    {
        $record = $this->route('clinicalRecord');

        return $record
            ? $this->user()->can('update', $record)
            : $this->user()->can('create', [ClinicalRecord::class, $this->route('patient')]);
    }

    public function rules(): array
    {
        /** @var ClinicalRecord|null $record */
        $record = $this->route('clinicalRecord');

        // Solo el admin elige el profesional; puede mantener uno ya asignado aunque esté inactivo.
        $physio = ['required', 'integer', Rule::exists('users', 'id')->where(fn ($q) => $q->where('attends_patients', true)
            ->where(fn ($q) => $q->where('is_active', true)->when($record, fn ($q) => $q->orWhere('id', $record->physiotherapist_id))))];

        $text = ['nullable', 'string', 'max:5000'];

        return [
            'physiotherapist_id' => $this->user()->isAdmin() ? $physio : ['nullable'],
            'opened_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today', 'after:'.now()->subYears(30)->toDateString()],
            'chief_complaint' => ['required', 'string', 'max:2000'],
            'medical_diagnosis' => $text,
            'referring_doctor' => ['nullable', 'string', 'max:200'],
            'physio_diagnosis' => $text,
            'treatment_goals' => $text,
            'treatment_plan' => $text,
        ];
    }

    public function attributes(): array
    {
        return [
            'physiotherapist_id' => 'el fisioterapeuta',
            'opened_on' => 'la fecha de inicio',
            'chief_complaint' => 'el motivo de consulta',
            'medical_diagnosis' => 'el diagnóstico médico',
            'referring_doctor' => 'el médico derivante',
            'physio_diagnosis' => 'el diagnóstico fisioterapéutico',
            'treatment_goals' => 'los objetivos',
            'treatment_plan' => 'el plan de tratamiento',
        ];
    }

    public function messages(): array
    {
        return ['opened_on.before_or_equal' => 'La fecha de inicio no puede ser futura.'];
    }

    /** Datos para guardar: el profesional que no es admin queda asignado a sí mismo (al crear). */
    public function recordData(?ClinicalRecord $record = null): array
    {
        $data = $this->safe()->except('physiotherapist_id');
        /** @var User $user */
        $user = $this->user();

        if ($user->isAdmin()) {
            $data['physiotherapist_id'] = (int) $this->validated('physiotherapist_id');
        } elseif (! $record) {
            $data['physiotherapist_id'] = $user->id;
        }

        return $data;
    }
}
