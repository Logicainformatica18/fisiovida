<?php

namespace App\Http\Middleware;

use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Middleware;
use Tighten\Ziggy\Ziggy;

class HandleInertiaRequests extends Middleware
{
    /**
     * @see https://inertiajs.com/server-side-setup#root-template
     */
    protected $rootView = 'app';

    /**
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Datos compartidos con todas las páginas React.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => fn (): array => $this->authData($request),
            'ziggy' => fn (): array => [
                ...(new Ziggy)->toArray(),
                'location' => $request->url(),
            ],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
            ],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }

    /**
     * Solo los campos necesarios del usuario y sus permisos para la interfaz.
     * (La autorización real siempre se comprueba en el servidor.)
     *
     * @return array{user: array<string, mixed>|null, can: array<string, bool>}
     */
    private function authData(Request $request): array
    {
        $user = $request->user();

        if (! $user) {
            return ['user' => null, 'can' => []];
        }

        return [
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role->value,
                'role_label' => $user->role->label(),
                'attends_patients' => $user->attends_patients,
            ],
            'can' => [
                'manageUsers' => $user->can('viewAny', User::class),
                'manageSettings' => $user->can('manage-settings'),
                'viewAudit' => $user->can('view-audit'),
                'viewClinical' => $user->can('view-clinical'),
                'manageCatalog' => $user->can('manage-catalog'),
            ],
        ];
    }
}
