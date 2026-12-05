<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * - Cuenta desactivada con sesión abierta: se cierra la sesión.
 * - Contraseña temporal (creada o restablecida por el admin): solo puede ir a la
 *   pantalla de cambio de contraseña o cerrar sesión hasta que la cambie.
 */
class EnsureAccountIsUsable
{
    private const ALLOWED_WHILE_MUST_CHANGE = ['password.force', 'password.force.update', 'logout'];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return $next($request);
        }

        if (! $user->is_active) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors(['email' => __('auth.inactive')]);
        }

        if ($user->must_change_password && ! $request->routeIs(self::ALLOWED_WHILE_MUST_CHANGE)) {
            return redirect()->route('password.force');
        }

        return $next($request);
    }
}
