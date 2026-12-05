<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

/** Cambio obligatorio de la contraseña temporal asignada por el administrador. */
class ForcedPasswordChangeController extends Controller
{
    public function edit(Request $request): Response|RedirectResponse
    {
        if (! $request->user()->must_change_password) {
            return redirect()->route('dashboard');
        }

        return Inertia::render('auth/force-password-change');
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'password' => ['required', Password::defaults(), 'confirmed'],
        ]);

        if (Hash::check($validated['password'], $user->password)) {
            return back()->withErrors(['password' => 'La nueva contraseña debe ser distinta de la temporal.']);
        }

        $user->password = $validated['password'];
        $user->must_change_password = false;
        $user->save(); // Auditable registra el cambio (solo nombres de campos)

        $request->session()->regenerate();

        return redirect()->route('dashboard')->with('success', 'Contraseña actualizada. ¡Bienvenido!');
    }
}
