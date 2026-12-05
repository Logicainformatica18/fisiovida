<?php

use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\Catalog\DiscountController;
use App\Http\Controllers\Admin\Catalog\PackagePlanController;
use App\Http\Controllers\Admin\Catalog\ServiceController;
use App\Http\Controllers\Admin\Settings\BusinessHoursController;
use App\Http\Controllers\Admin\Settings\ClinicClosureController;
use App\Http\Controllers\Admin\Settings\ClinicSettingsController;
use App\Http\Controllers\Admin\Settings\ConsentTemplateController;
use App\Http\Controllers\Admin\Settings\ServerStatusController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\AgendaController;
use App\Http\Controllers\Billing\CashController;
use App\Http\Controllers\Billing\PaymentController;
use App\Http\Controllers\Clinical\AssessmentController;
use App\Http\Controllers\Clinical\ClinicalHistoryController;
use App\Http\Controllers\Clinical\ClinicalRecordController;
use App\Http\Controllers\Clinical\EvolutionController;
use App\Http\Controllers\Clinical\PatientMediaController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PatientConsentController;
use App\Http\Controllers\PatientController;
use App\Http\Controllers\PatientPackageController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard')->name('home');

Route::middleware('auth')->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    // Agenda (Módulo 6).
    Route::get('agenda', [AgendaController::class, 'index'])->name('agenda.index');
    Route::post('agenda/citas', [AgendaController::class, 'store'])->name('agenda.store');
    Route::put('agenda/citas/{appointment}', [AgendaController::class, 'update'])->name('agenda.update');
    Route::post('agenda/citas/{appointment}/estado', [AgendaController::class, 'status'])->name('agenda.status');
    Route::post('agenda/citas/{appointment}/cancelar', [AgendaController::class, 'cancel'])->name('agenda.cancel');
    Route::get('agenda/buscar-pacientes', [AgendaController::class, 'searchPatients'])->name('agenda.patients');
    Route::get('pacientes/{patient}/citas', [AgendaController::class, 'patientAppointments'])->name('patients.appointments');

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

    // Historia clínica (Módulo 3). Recepción: 403 en todas (Policies).
    Route::prefix('pacientes/{patient}/historia')->name('patients.history.')->group(function () {
        Route::get('/', [ClinicalHistoryController::class, 'index'])->name('index');
        Route::get('imprimir', [ClinicalHistoryController::class, 'print'])->name('print');
        Route::put('antecedentes', [ClinicalHistoryController::class, 'updateBackground'])->name('background.update');
        Route::get('revisiones/{type}/{id}', [ClinicalHistoryController::class, 'revisions'])
            ->whereIn('type', ['antecedentes', 'episodio', 'evaluacion', 'nota'])
            ->whereNumber('id')
            ->name('revisions');

        Route::scopeBindings()->group(function () {
            Route::get('episodios/crear', [ClinicalRecordController::class, 'create'])->name('records.create');
            Route::post('episodios', [ClinicalRecordController::class, 'store'])->name('records.store');
            Route::get('episodios/{clinicalRecord}', [ClinicalRecordController::class, 'show'])->name('records.show');
            Route::get('episodios/{clinicalRecord}/editar', [ClinicalRecordController::class, 'edit'])->name('records.edit');
            Route::put('episodios/{clinicalRecord}', [ClinicalRecordController::class, 'update'])->name('records.update');
            Route::post('episodios/{clinicalRecord}/cerrar', [ClinicalRecordController::class, 'close'])->name('records.close');
            Route::post('episodios/{clinicalRecord}/reabrir', [ClinicalRecordController::class, 'reopen'])->name('records.reopen');
            Route::delete('episodios/{clinicalRecord}', [ClinicalRecordController::class, 'destroy'])->name('records.destroy');

            Route::get('episodios/{clinicalRecord}/evaluaciones/crear', [AssessmentController::class, 'create'])->name('assessments.create');
            Route::post('episodios/{clinicalRecord}/evaluaciones', [AssessmentController::class, 'store'])->name('assessments.store');
            Route::get('episodios/{clinicalRecord}/evaluaciones/{assessment}', [AssessmentController::class, 'show'])->name('assessments.show');
            Route::get('episodios/{clinicalRecord}/evaluaciones/{assessment}/editar', [AssessmentController::class, 'edit'])->name('assessments.edit');
            Route::put('episodios/{clinicalRecord}/evaluaciones/{assessment}', [AssessmentController::class, 'update'])->name('assessments.update');
            Route::delete('episodios/{clinicalRecord}/evaluaciones/{assessment}', [AssessmentController::class, 'destroy'])->name('assessments.destroy');
        });
    });

    // Evolución (Módulo 8): notas SOAP y gráficos por episodio.
    Route::prefix('pacientes/{patient}/evolucion')->name('patients.evolution.')->scopeBindings()->group(function () {
        Route::get('/', [EvolutionController::class, 'index'])->name('index');
        Route::post('episodios/{clinicalRecord}/notas', [EvolutionController::class, 'storeNote'])->name('notes.store');
        Route::put('episodios/{clinicalRecord}/notas/{progressNote}', [EvolutionController::class, 'updateNote'])->name('notes.update');
        Route::delete('episodios/{clinicalRecord}/notas/{progressNote}', [EvolutionController::class, 'destroyNote'])->name('notes.destroy');
    });

    // Paquetes del paciente (Módulo 4).
    Route::prefix('pacientes/{patient}/paquetes')->name('patients.packages.')->scopeBindings()->group(function () {
        Route::get('/', [PatientPackageController::class, 'index'])->name('index');
        Route::post('/', [PatientPackageController::class, 'store'])->name('store');
        Route::post('{package}/sesiones', [PatientPackageController::class, 'use'])->name('use');
        Route::post('{package}/sesiones/{usage}/revertir', [PatientPackageController::class, 'revertUsage'])->name('revert');
        Route::post('{package}/ampliar', [PatientPackageController::class, 'extend'])->name('extend');
        Route::post('{package}/anular', [PatientPackageController::class, 'cancel'])->name('cancel');
    });

    // Fotos y videos (Módulo 9). Archivos privados: URL firmada + sesión + Policy.
    Route::prefix('pacientes/{patient}/pagos')->name('patients.payments.')->scopeBindings()->group(function () {
        Route::get('/', [PaymentController::class, 'index'])->name('index');
        Route::post('/', [PaymentController::class, 'store'])->name('store');
        Route::post('{payment}/anular', [PaymentController::class, 'void'])->name('void');
        Route::get('{payment}/comprobante', [PaymentController::class, 'receipt'])->name('receipt');
        Route::post('citas/{appointment}/descuento', [PaymentController::class, 'discount'])->name('discount');
    });
    Route::get('caja', [CashController::class, 'index'])->name('cash.index');

    Route::prefix('pacientes/{patient}/fotos-videos')->name('patients.media.')->scopeBindings()->group(function () {
        Route::get('/', [PatientMediaController::class, 'index'])->name('index');
        Route::post('/', [PatientMediaController::class, 'store'])->name('store');
        Route::put('{medium}', [PatientMediaController::class, 'update'])->name('update');
        Route::delete('{medium}', [PatientMediaController::class, 'destroy'])->name('destroy');
        Route::get('{medium}/archivo', [PatientMediaController::class, 'file'])->middleware('signed')->name('file');
        Route::get('{medium}/miniatura', [PatientMediaController::class, 'thumbnail'])->middleware('signed')->name('thumbnail');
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

        // Catálogo (Módulo 4): servicios y planes de paquete.
        Route::get('catalogo', [ServiceController::class, 'index'])->name('catalog.index');
        Route::post('catalogo/servicios', [ServiceController::class, 'store'])->name('catalog.services.store');
        Route::put('catalogo/servicios/{service}', [ServiceController::class, 'update'])->name('catalog.services.update');
        Route::post('catalogo/paquetes', [PackagePlanController::class, 'store'])->name('catalog.plans.store');
        Route::put('catalogo/paquetes/{plan}', [PackagePlanController::class, 'update'])->name('catalog.plans.update');
        Route::post('catalogo/descuentos', [DiscountController::class, 'store'])->name('catalog.discounts.store');
        Route::put('catalogo/descuentos/{discount}', [DiscountController::class, 'update'])->name('catalog.discounts.update');
    });
});

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
