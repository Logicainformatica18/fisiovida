<?php

namespace App\Http\Requests\Agenda;

use App\Models\Appointment;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Crear o reprogramar una cita. Las reglas de horario y cruces están en AppointmentScheduler. */
class AppointmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $appointment = $this->route('appointment');

        return $appointment ? $this->user()->can('update', $appointment) : $this->user()->can('create', Appointment::class);
    }

    public function rules(): array
    {
        /** @var Appointment|null $current */
        $current = $this->route('appointment');

        return [
            'patient_id' => ['required', 'integer', Rule::exists('patients', 'id')->whereNull('deleted_at')],
            'professional_id' => ['required', 'integer', Rule::exists('users', 'id')->where(fn ($q) => $q->where('attends_patients', true)
                ->where(fn ($q) => $q->where('is_active', true)->when($current, fn ($q) => $q->orWhere('id', $current->professional_id))))],
            'service_id' => ['nullable', 'required_without:patient_package_id', 'integer', Rule::exists('services', 'id')->where(fn ($q) => $q->where('is_active', true)
                ->when($current?->service_id, fn ($q) => $q->orWhere('id', $current->service_id)))],
            'patient_package_id' => ['nullable', 'integer'],
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.today()->subDays(30)->toDateString(), 'before_or_equal:'.today()->addYear()->toDateString()],
            'time' => ['required', 'date_format:H:i'],
            'duration_minutes' => ['required', 'integer', 'min:5', 'max:480'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function attributes(): array
    {
        return [
            'patient_id' => 'el paciente',
            'professional_id' => 'el profesional',
            'service_id' => 'el servicio',
            'patient_package_id' => 'el paquete',
            'date' => 'la fecha',
            'time' => 'la hora',
            'duration_minutes' => 'la duración',
            'notes' => 'la nota',
        ];
    }

    public function messages(): array
    {
        return [
            'service_id.required_without' => 'Elige el servicio o un paquete del paciente.',
            'date.after_or_equal' => 'No se pueden registrar citas de hace más de 30 días.',
        ];
    }

    /** Datos para AppointmentScheduler::save(). */
    public function appointmentData(): array
    {
        $start = CarbonImmutable::createFromFormat('Y-m-d H:i', $this->validated('date').' '.$this->validated('time'));

        return [
            'patient_id' => (int) $this->validated('patient_id'),
            'professional_id' => (int) $this->validated('professional_id'),
            'service_id' => $this->validated('service_id') ? (int) $this->validated('service_id') : null,
            'patient_package_id' => $this->validated('patient_package_id') ? (int) $this->validated('patient_package_id') : null,
            'starts_at' => $start->startOfMinute(),
            'ends_at' => $start->startOfMinute()->addMinutes((int) $this->validated('duration_minutes')),
            'notes' => $this->validated('notes'),
        ];
    }
}
