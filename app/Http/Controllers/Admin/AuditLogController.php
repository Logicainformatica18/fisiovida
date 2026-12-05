<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class AuditLogController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('view-audit');

        $filters = $request->validate([
            'user' => ['nullable', 'integer'],
            'event' => ['nullable', Rule::in(array_keys(Audit::EVENTS))],
            'type' => ['nullable', Rule::in(array_keys(Audit::TYPES))],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $logs = AuditLog::query()
            ->with('user:id,name')
            ->when($filters['user'] ?? null, fn ($q, $id) => $q->where('user_id', $id))
            ->when($filters['event'] ?? null, fn ($q, $event) => $q->where('event', $event))
            ->when($filters['type'] ?? null, fn ($q, $type) => $q->where('auditable_type', $type))
            ->when($filters['from'] ?? null, fn ($q, $from) => $q->where('created_at', '>=', $from.' 00:00:00'))
            ->when($filters['to'] ?? null, fn ($q, $to) => $q->where('created_at', '<=', $to.' 23:59:59'))
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString()
            ->through(fn (AuditLog $log) => [
                'id' => $log->id,
                'created_at' => $log->created_at->toIso8601String(),
                'user' => $log->user?->name,
                'event' => $log->event,
                'event_label' => Audit::EVENTS[$log->event] ?? $log->event,
                'type_label' => $log->auditable_type ? (Audit::TYPES[$log->auditable_type] ?? $log->auditable_type) : null,
                'auditable_id' => $log->auditable_id,
                'changed_fields' => $log->changed_fields ?? [],
                'meta' => $log->meta ?? [],
                'ip_address' => $log->ip_address,
            ]);

        return Inertia::render('admin/audit/index', [
            'logs' => $logs,
            'filters' => [
                'user' => isset($filters['user']) ? (string) $filters['user'] : '',
                'event' => $filters['event'] ?? '',
                'type' => $filters['type'] ?? '',
                'from' => $filters['from'] ?? '',
                'to' => $filters['to'] ?? '',
            ],
            'users' => User::query()->orderBy('name')->get(['id', 'name'])
                ->map(fn (User $u) => ['value' => (string) $u->id, 'label' => $u->name]),
            'events' => collect(Audit::EVENTS)->map(fn ($label, $value) => compact('value', 'label'))->values(),
            'types' => collect(Audit::TYPES)->map(fn ($label, $value) => compact('value', 'label'))->values(),
        ]);
    }
}
