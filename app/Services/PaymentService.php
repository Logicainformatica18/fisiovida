<?php

namespace App\Services;

use App\Enums\AppointmentStatus;
use App\Enums\PaymentMethod;
use App\Models\Appointment;
use App\Models\Patient;
use App\Models\PatientPackage;
use App\Models\Payment;
use App\Models\User;
use App\Support\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Cargos (citas y paquetes), saldos, registro y anulación de pagos.
 */
class PaymentService
{
    /** Citas que pueden tener cargo (no cancelada ni no asistió). */
    public function chargeableAppointments(Patient $patient): Collection
    {
        return $patient->appointments()
            ->withPaid()
            ->with('service:id,name', 'discountApplication')
            ->whereIn('status', [AppointmentStatus::Programada->value, AppointmentStatus::Confirmada->value, AppointmentStatus::Atendida->value])
            ->where('price_cents', '>', 0)
            ->orderBy('starts_at')
            ->get();
    }

    public function chargeablePackages(Patient $patient): Collection
    {
        return $patient->packages()->withPaid()->withUsage()->whereNull('cancelled_at')->where('total_cents', '>', 0)->orderBy('purchased_on')->get();
    }

    /** Deuda: saldo de citas atendidas + saldo de paquetes vendidos. */
    public function debtCents(Collection $appointments, Collection $packages): int
    {
        return $appointments->filter(fn (Appointment $a) => $a->status === AppointmentStatus::Atendida)->sum(fn (Appointment $a) => $a->balanceCents())
            + $packages->sum(fn (PatientPackage $p) => $p->balanceCents());
    }

    /**
     * Registra un pago asignado a uno o varios cargos del paciente.
     *
     * @param  array{paid_on: string, method: string, reference: string|null, notes: string|null}  $data
     * @param  list<array{type: string, id: int, amount_cents: int}>  $allocations
     */
    public function register(Patient $patient, array $data, array $allocations): Payment
    {
        $allocations = array_values(array_filter($allocations, fn ($a) => $a['amount_cents'] > 0));
        if ($allocations === []) {
            throw ValidationException::withMessages(['allocations' => 'Indica cuánto se paga de al menos un cargo.']);
        }

        return DB::transaction(function () use ($patient, $data, $allocations) {
            $payment = new Payment([
                'paid_on' => $data['paid_on'],
                'method' => PaymentMethod::from($data['method']),
                'amount_cents' => array_sum(array_column($allocations, 'amount_cents')),
                'reference' => $data['reference'] ?: null,
                'notes' => $data['notes'] ?: null,
            ]);
            $payment->patient_id = $patient->id;

            $charges = [];
            foreach ($allocations as $i => $row) {
                $charge = $this->lockCharge($patient, $row['type'], $row['id'], "allocations.{$i}.amount");
                if ($row['amount_cents'] > $charge->balanceCents()) {
                    throw ValidationException::withMessages(["allocations.{$i}.amount" => 'El monto supera el saldo pendiente ('.Money::format($charge->balanceCents()).').']);
                }
                $charges[] = [$charge, $row['amount_cents']];
            }

            // Correlativo: se toma el mayor con bloqueo; el índice único impide duplicados.
            $payment->number = (int) Payment::query()->lockForUpdate()->max('number') + 1;
            $payment->save();

            foreach ($charges as [$charge, $amount]) {
                $allocation = $payment->allocations()->make(['amount_cents' => $amount]);
                $allocation->allocatable()->associate($charge);
                $allocation->save();
            }

            return $payment;
        });
    }

    public function void(Payment $payment, string $reason, User $user): void
    {
        if ($payment->isVoided()) {
            return;
        }

        $payment->forceFill(['voided_at' => now(), 'voided_by' => $user->id, 'void_reason' => $reason])->save();
    }

    /** Cargo del paciente, bloqueado para la transacción y con lo pagado cargado. */
    private function lockCharge(Patient $patient, string $type, int $id, string $field): Appointment|PatientPackage
    {
        /** @var class-string<Model> $class */
        $class = match ($type) {
            'appointment' => Appointment::class,
            'patient_package' => PatientPackage::class,
            default => throw ValidationException::withMessages([$field => 'Cargo no válido.']),
        };

        $charge = $class::query()->whereKey($id)->where('patient_id', $patient->id)->lockForUpdate()->first();
        if (! $charge || $charge->chargeCents() === 0) {
            throw ValidationException::withMessages([$field => 'Ese cargo no se puede pagar.']);
        }

        return $charge;
    }
}
