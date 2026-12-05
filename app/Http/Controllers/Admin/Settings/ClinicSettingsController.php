<?php

namespace App\Http\Controllers\Admin\Settings;

use App\Http\Controllers\Controller;
use App\Support\ClinicSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/** Datos de la clínica (recibo) y parámetros generales. */
class ClinicSettingsController extends Controller
{
    public function edit(): Response
    {
        Gate::authorize('manage-settings');

        return Inertia::render('admin/settings/clinic', ['settings' => ClinicSettings::all()]);
    }

    public function update(Request $request): RedirectResponse
    {
        Gate::authorize('manage-settings');

        $validated = $request->validate([
            'clinic_name' => ['required', 'string', 'max:150'],
            'ruc' => ['nullable', 'digits:11'],
            'address' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'receipt_footer' => ['nullable', 'string', 'max:500'],
            'anpd_registration' => ['nullable', 'string', 'max:50'],
            'default_appointment_minutes' => ['required', 'integer', 'min:15', 'max:240'],
            'active_patient_days' => ['required', 'integer', 'min:7', 'max:365'],
        ], attributes: [
            'clinic_name' => 'el nombre de la clínica',
            'ruc' => 'el RUC',
            'address' => 'la dirección',
            'phone' => 'el teléfono',
            'receipt_footer' => 'el pie del recibo',
            'anpd_registration' => 'el N.° de inscripción ante la ANPD',
            'default_appointment_minutes' => 'la duración de cita',
            'active_patient_days' => 'los días de paciente activo',
        ]);

        ClinicSettings::set($validated);

        return back()->with('success', 'Datos de la clínica guardados.');
    }
}
