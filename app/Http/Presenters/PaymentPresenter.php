<?php

namespace App\Http\Presenters;

use App\Models\Appointment;
use App\Models\PatientPackage;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/** Cargos y pagos tal como los recibe la interfaz. */
class PaymentPresenter
{
    public static function describe(?Model $charge): string
    {
        return match (true) {
            $charge instanceof Appointment => ($charge->service?->name ?? 'Cita').' · '.$charge->starts_at->format('d/m/Y H:i'),
            $charge instanceof PatientPackage => 'Paquete '.$charge->name,
            default => 'Cargo eliminado',
        };
    }

    public static function charge(Appointment|PatientPackage $charge, User $user): array
    {
        $isAppointment = $charge instanceof Appointment;

        return [
            'key' => $charge->getMorphClass().'-'.$charge->id,
            'type' => $charge->getMorphClass(),
            'id' => $charge->id,
            'description' => self::describe($charge),
            'date' => $isAppointment ? $charge->starts_at->toDateString() : $charge->purchased_on->toDateString(),
            'status_label' => $isAppointment ? $charge->status->label() : $charge->status()->label(),
            'is_debt' => ! $isAppointment || $charge->status->value === 'atendida',
            'list_cents' => $isAppointment ? $charge->price_cents : $charge->list_price_cents,
            'discount_cents' => $charge->discount_cents,
            'total_cents' => $charge->chargeCents(),
            'paid_cents' => $charge->paidCents(),
            'balance_cents' => $charge->balanceCents(),
            'discount' => DiscountPresenter::application($charge->discountApplication),
            'can_discount' => $isAppointment && $charge->discount_cents === 0 && $charge->discountApplication === null && $charge->paidCents() === 0,
        ];
    }

    public static function payment(Payment $payment, User $user): array
    {
        return [
            'id' => $payment->id,
            'number' => $payment->receiptNumber(),
            'patient' => $payment->relationLoaded('patient') ? ['id' => $payment->patient->id, 'full_name' => $payment->patient->full_name] : null,
            'paid_on' => $payment->paid_on->toDateString(),
            'method' => $payment->method->value,
            'method_label' => $payment->method->label(),
            'amount_cents' => $payment->amount_cents,
            'reference' => $payment->reference,
            'notes' => $payment->notes,
            'registered_by' => $payment->creator?->name,
            'created_at' => $payment->created_at?->toIso8601String(),
            'voided' => $payment->isVoided(),
            'voided_at' => $payment->voided_at?->toIso8601String(),
            'voided_by' => $payment->voider?->name,
            'void_reason' => $payment->void_reason,
            'allocations' => $payment->allocations->map(fn (PaymentAllocation $a) => [
                'description' => self::describe($a->allocatable),
                'amount_cents' => $a->amount_cents,
            ]),
            'receipt_url' => route('patients.payments.receipt', [$payment->patient_id, $payment->id]),
            'can' => ['void' => $user->can('void', $payment)],
        ];
    }
}
