<?php

namespace App\Http\Presenters;

use App\Models\PackageExtension;
use App\Models\PackageUsage;
use App\Models\PatientPackage;
use App\Models\User;

/** Paquetes del paciente tal como los recibe la interfaz. */
class PackagePresenter
{
    public static function package(PatientPackage $p, User $user): array
    {
        $status = $p->status();

        return [
            'id' => $p->id,
            'name' => $p->name,
            'service' => $p->service?->name,
            'sessions_total' => $p->sessions_total,
            'sessions_used' => $p->usedSessions(),
            'sessions_remaining' => $p->remainingSessions(),
            'list_price_cents' => $p->list_price_cents,
            'discount_cents' => $p->discount_cents,
            'total_cents' => $p->total_cents,
            'paid_cents' => $p->paidCents(),
            'balance_cents' => $p->balanceCents(),
            'discount' => DiscountPresenter::application($p->discountApplication),
            'purchased_on' => $p->purchased_on->toDateString(),
            'expires_on' => $p->expires_on?->toDateString(),
            'status' => $status->value,
            'status_label' => $status->label(),
            'cancelled_at' => $p->cancelled_at?->toIso8601String(),
            'cancel_reason' => $p->cancel_reason,
            'sold_by' => $p->creator?->name,
            'usages' => $p->allUsages->sortByDesc('used_on')->values()->map(fn (PackageUsage $u) => [
                'id' => $u->id,
                'used_on' => $u->used_on->toDateString(),
                'note' => $u->note,
                'registered_by' => $u->creator?->name,
                'reverted' => $u->isReverted(),
                'revert_reason' => $u->revert_reason,
                'appointment_id' => $u->appointment_id ?? null,
            ]),
            'extensions' => $p->extensions->map(fn (PackageExtension $e) => [
                'previous' => $e->previous_expires_on?->toDateString(),
                'new' => $e->new_expires_on->toDateString(),
                'reason' => $e->reason,
                'by' => $e->creator?->name,
                'at' => $e->created_at?->toIso8601String(),
            ]),
            'can' => [
                'use' => $user->can('registerUsage', $p),
                'revert' => $user->can('revertUsage', $p),
                'extend' => $user->can('extend', $p),
                'cancel' => $user->can('cancel', $p),
            ],
        ];
    }
}
