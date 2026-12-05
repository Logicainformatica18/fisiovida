<?php

use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\Settings\BusinessHoursController;
use App\Http\Controllers\Admin\Settings\ClinicClosureController;
use App\Http\Controllers\Admin\Settings\ClinicSettingsController;
use App\Http\Controllers\Admin\Settings\ConsentTemplateController;
use App\Http\Controllers\Admin\Settings\ServerStatusController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PatientConsentController;
use App\Http\Controllers\PatientController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard')->name('home');

Route::middleware('auth')->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    // Pacientes (autorización en PatientPolicy).
    Route::resource('pacientes', PatientController::class)
        ->parameters(['pacientes' => 'patient'])
        ->names('patients');
    Route::patch('pacientes/{patient}/restaurar', [PatientController::class, 'restore'])
        ->withTrashed()
        ->name('patients.restore');

    Route::prefix('pacientes/{patient}/consentimiento')->name('patients.consents.')->group(function () {
        Route::get('/', [PatientConsentController::class, 'index'])->name('index');
        Route::get('imprimir', [PatientConsentController::class, 'print'])->name('print');
        Route::post('/', [PatientConsentController::class, 'store'])->name('store');
        Route::post('{consent}/documento', [PatientConsentController::class, 'attachDocument'])->name('attach');
        Route::patch('{consent}/revocar', [PatientConsentController::class, 'revoke'])->name('revoke');
        // Archivo privado: URL firmada temporal, además de sesión y Policy.
        Route::get('{consent}/documento', [PatientConsentController::class, 'document'])
            ->middleware('signed')
            ->name('document');
    });

    // Administración (la autorización está en Policies/Gates de cada controlador).
    Route::prefix('admin')->name('admin.')->group(function () {
        Route::resource('usuarios', UserController::class)
            ->parameters(['usuarios' => 'user'])
            ->names('users')
            ->except(['show', 'destroy']);
        Route::patch('usuarios/{user}/estado', [UserController::class, 'toggleActive'])->name('users.toggle-active');
        Route::put('usuarios/{user}/password', [UserController::class, 'resetPassword'])->name('users.reset-password');

        Route::prefix('configuracion')->name('settings.')->group(function () {
            Route::redirect('/', '/admin/configuracion/clinica');
            Route::get('clinica', [ClinicSettingsController::class, 'edit'])->name('clinic');
            Route::put('clinica', [ClinicSettingsController::class, 'update'])->name('clinic.update');
            Route::get('horario', [BusinessHoursController::class, 'edit'])->name('hours');
            Route::put('horario', [BusinessHoursController::class, 'update'])->name('hours.update');
            Route::get('feriados', [ClinicClosureController::class, 'index'])->name('closures');
            Route::post('feriados', [ClinicClosureController::class, 'store'])->name('closures.store');
            Route::post('feriados/nacionales', [ClinicClosureController::class, 'loadNational'])->name('closures.national');
            Route::delete('feriados/{closure}', [ClinicClosureController::class, 'destroy'])->name('closures.destroy');
            Route::get('servidor', [ServerStatusController::class, 'show'])->name('server');
            Route::get('consentimiento', [ConsentTemplateController::class, 'index'])->name('consent');
            Route::get('consentimiento/nueva-version', [ConsentTemplateController::class, 'create'])->name('consent.create');
            Route::post('consentimiento', [ConsentTemplateController::class, 'store'])->name('consent.store');
        });

        Route::get('auditoria', [AuditLogController::class, 'index'])->name('audit.index');
    });
});

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
