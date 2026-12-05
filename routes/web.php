<?php

use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\Settings\BusinessHoursController;
use App\Http\Controllers\Admin\Settings\ClinicClosureController;
use App\Http\Controllers\Admin\Settings\ClinicSettingsController;
use App\Http\Controllers\Admin\Settings\ServerStatusController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard')->name('home');

Route::middleware('auth')->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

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
        });

        Route::get('auditoria', [AuditLogController::class, 'index'])->name('audit.index');
    });
});

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
