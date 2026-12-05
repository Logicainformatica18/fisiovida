<?php

namespace App\Http\Presenters;

use App\Models\Appointment;
use App\Models\User;

class AppointmentPresenter
{
    public static function appointment(Appointment $a, User $user): array
    {
        return [
            'id' => $a->id,
            'patient' => [
                'id' => $a->patient_id,
                'name' => $a->patient?->full_name,
                'code' => $a->patient?->code,
                'phone' => $a->patient?->phone ?: $a->patient?->guardian_phone,
            ],
            'professional_id' => $a->professional_id,
            'professional' => $a->professional?->name,
            'service_id' => $a->service_id,
            'service' => $a->service?->name,
            'color' => $a->service?->color ?? $a->professional?->agenda_color,
            'package_id' => $a->patient_package_id,
            'package' => $a->package?->name,
            'date' => $a->starts_at->toDateString(),
            'start' => $a->starts_at->format('H:i'),
            'end' => $a->ends_at->format('H:i'),
            'duration_minutes' => $a->durationMinutes(),
            'status' => $a->status->value,
            'status_label' => $a->status->label(),
            'price_cents' => $a->price_cents,
            'notes' => $a->notes,
            'cancel_reason' => $a->cancel_reason,
            'can' => [
                'update' => $user->can('update', $a),
                'changeStatus' => $user->can('changeStatus', $a),
                'cancel' => $user->can('cancel', $a),
            ],
        ];
    }
}
