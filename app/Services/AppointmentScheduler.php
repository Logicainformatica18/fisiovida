<?php

namespace App\Services;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\BusinessHour;
use App\Models\ClinicClosure;
use App\Models\PackageUsage;
use App\Models\Patient;
use App\Models\PatientPackage;
use App\Models\Service;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Reglas de la agenda: horario de atención, feriados, sin cruces de profesional
 * ni de paciente (transacción + bloqueo de filas) y consumo de paquetes.
 */
class AppointmentScheduler
{
    /**
     * Crea o reprograma una cita.
     *
     * @param  array{patient_id: int, professional_id: int, service_id: int|null, patient_package_id: int|null, starts_at: CarbonImmutable, ends_at: CarbonImmutable, notes: string|null}  $data
     */
    public function save(Appointment $appointment, array $data): Appointment
    {
        $this->assertWithinBusinessHours($data['starts_at'], $data['ends_at']);

        return DB::transaction(function () use ($appointment, $data) {
            // Bloqueo en orden fijo (profesional, paciente) para serializar reservas simultáneas.
            $professional = User::whereKey($data['professional_id'])->lockForUpdate()->firstOrFail();
            $patient = Patient::whereKey($data['patient_id'])->lockForUpdate()->firstOrFail();

            $this->assertNoOverlap($appointment, 'professional_id', $professional->id, $data, 'El profesional ya tiene una cita en ese horario.');
            $this->assertNoOverlap($appointment, 'patient_id', $patient->id, $data, 'El paciente ya tiene una cita en ese horario.');

            $package = $this->resolvePackage($appointment, $patient, $data['patient_package_id']);
            $serviceId = $package?->service_id ?? $data['service_id'];
            $priceChanged = ! $appointment->exists
                || $appointment->service_id !== $serviceId
                || $appointment->patient_package_id !== $package?->id;

            $appointment->fill([
                'patient_id' => $patient->id,
                'professional_id' => $professional->id,
                'service_id' => $serviceId,
                'patient_package_id' => $package?->id,
                'starts_at' => $data['starts_at'],
                'ends_at' => $data['ends_at'],
                'notes' => $data['notes'],
            ]);

            if ($priceChanged && $appointment->exists && ($appointment->discount_cents > 0 || $appointment->hasActivePayments())) {
                throw ValidationException::withMessages(['service_id' => 'La cita tiene pagos o un descuento: no se puede cambiar el servicio ni el paquete.']);
            }

            if ($priceChanged) {
                $appointment->price_cents = $package ? 0 : (int) (Service::find($serviceId)?->price_cents ?? 0);
            }

            $appointment->status ??= AppointmentStatus::Programada;
            $appointment->save();

            return $appointment;
        });
    }

    public function changeStatus(Appointment $appointment, AppointmentStatus $status): void
    {
        if ($appointment->status === AppointmentStatus::Cancelada) {
            throw ValidationException::withMessages(['status' => 'La cita está cancelada: crea una nueva.']);
        }

        if ($status === AppointmentStatus::Cancelada) {
            throw ValidationException::withMessages(['status' => 'Para cancelar indica el motivo.']);
        }

        if (in_array($status, [AppointmentStatus::Atendida, AppointmentStatus::NoAsistio], true) && $appointment->starts_at->startOfDay()->gt(today())) {
            throw ValidationException::withMessages(['status' => 'Solo se puede marcar el día de la cita o después.']);
        }

        if ($status === AppointmentStatus::NoAsistio && $appointment->hasActivePayments()) {
            throw ValidationException::withMessages(['status' => 'La cita tiene pagos: el administrador debe anularlos antes.']);
        }

        DB::transaction(function () use ($appointment, $status) {
            $wasAttended = $appointment->status === AppointmentStatus::Atendida;
            $appointment->status = $status;
            $appointment->save();

            if ($status === AppointmentStatus::Atendida && ! $wasAttended) {
                $this->consumePackageSession($appointment);
            } elseif ($wasAttended && $status !== AppointmentStatus::Atendida) {
                $this->returnPackageSession($appointment, 'La cita cambió a «'.$status->label().'».');
            }
        });
    }

    public function cancel(Appointment $appointment, string $reason, User $user): void
    {
        if ($appointment->status === AppointmentStatus::Cancelada) {
            return;
        }

        if ($appointment->hasActivePayments()) {
            throw ValidationException::withMessages(['reason' => 'La cita tiene pagos: el administrador debe anularlos antes de cancelarla.']);
        }

        DB::transaction(function () use ($appointment, $reason, $user) {
            if ($appointment->status === AppointmentStatus::Atendida) {
                $this->returnPackageSession($appointment, 'Cita cancelada.');
            }

            $appointment->forceFill([
                'status' => AppointmentStatus::Cancelada,
                'cancelled_at' => now(),
                'cancelled_by' => $user->id,
                'cancel_reason' => $reason,
            ])->save();
        });
    }

    public function assertWithinBusinessHours(CarbonImmutable $start, CarbonImmutable $end): void
    {
        if ($end->lte($start) || ! $start->isSameDay($end)) {
            throw ValidationException::withMessages(['duration_minutes' => 'La cita debe empezar y terminar el mismo día.']);
        }

        $closure = ClinicClosure::where('date', $start->toDateString())->first();
        if ($closure) {
            throw ValidationException::withMessages(['date' => "La clínica no atiende ese día ({$closure->reason})."]);
        }

        $hours = BusinessHour::where('day_of_week', $start->dayOfWeekIso)->first();
        if (! $hours || ! $hours->is_open) {
            throw ValidationException::withMessages(['date' => 'La clínica no atiende ese día de la semana.']);
        }

        $opens = BusinessHour::shortTime($hours->opens_at);
        $closes = BusinessHour::shortTime($hours->closes_at);
        if ($start->format('H:i') < $opens || $end->format('H:i') > $closes) {
            throw ValidationException::withMessages(['time' => "Fuera del horario de atención ({$opens} a {$closes})."]);
        }
    }

    private function assertNoOverlap(Appointment $appointment, string $column, int $id, array $data, string $message): void
    {
        $clash = Appointment::query()
            ->where($column, $id)
            ->overlapping($data['starts_at'], $data['ends_at'])
            ->when($appointment->exists, fn ($q) => $q->whereKeyNot($appointment->id))
            ->exists();

        if ($clash) {
            throw ValidationException::withMessages(['time' => $message]);
        }
    }

    /** El paquete debe ser del paciente, estar activo y tener sesiones sin reservar. */
    private function resolvePackage(Appointment $appointment, Patient $patient, ?int $packageId): ?PatientPackage
    {
        if (! $packageId) {
            return null;
        }

        $package = PatientPackage::whereKey($packageId)->where('patient_id', $patient->id)->lockForUpdate()->first();
        if (! $package) {
            throw ValidationException::withMessages(['patient_package_id' => 'El paquete no pertenece al paciente.']);
        }

        // Si la cita ya usaba este paquete, no se vuelve a exigir disponibilidad.
        if ($appointment->exists && $appointment->patient_package_id === $package->id) {
            return $package;
        }

        if (! $package->isUsable()) {
            throw ValidationException::withMessages(['patient_package_id' => 'El paquete no está activo (vencido, completado o anulado).']);
        }

        $reserved = Appointment::where('patient_package_id', $package->id)
            ->whereIn('status', [AppointmentStatus::Programada->value, AppointmentStatus::Confirmada->value])
            ->when($appointment->exists, fn ($q) => $q->whereKeyNot($appointment->id))
            ->count();

        if ($package->remainingSessions() - $reserved <= 0) {
            throw ValidationException::withMessages(['patient_package_id' => 'Todas las sesiones del paquete ya están usadas o reservadas.']);
        }

        return $package;
    }

    /** Una cita reservada con paquete consume la sesión al atenderse (aunque el paquete haya vencido después). */
    private function consumePackageSession(Appointment $appointment): void
    {
        if (! $appointment->patient_package_id || $appointment->packageUsage()->exists()) {
            return;
        }

        $package = PatientPackage::whereKey($appointment->patient_package_id)->lockForUpdate()->first();
        if (! $package || $package->cancelled_at !== null) {
            return;
        }

        if ($package->remainingSessions() <= 0) {
            throw ValidationException::withMessages(['status' => 'El paquete ya no tiene sesiones disponibles.']);
        }

        $usage = new PackageUsage(['used_on' => $appointment->starts_at->toDateString(), 'note' => 'Cita del '.$appointment->starts_at->format('d/m/Y H:i')]);
        $usage->appointment_id = $appointment->id;
        $usage->package()->associate($package);
        $usage->save();
    }

    private function returnPackageSession(Appointment $appointment, string $reason): void
    {
        $usage = $appointment->packageUsage()->first();
        $usage?->forceFill(['reverted_at' => now(), 'reverted_by' => auth()->id(), 'revert_reason' => $reason])->save();
    }
}
