<?php

namespace App\Http\Controllers;

use App\Enums\ReferralSource;
use App\Enums\Sex;
use App\Http\Presenters\PatientPresenter;
use App\Http\Requests\PatientRequest;
use App\Models\Patient;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class PatientController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Patient::class);

        $canViewTrashed = $request->user()->can('viewTrashed', Patient::class);

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'sex' => ['nullable', Rule::enum(Sex::class)],
            'age' => ['nullable', 'in:minor,adult,senior'],
            'referral' => ['nullable', Rule::enum(ReferralSource::class)],
            'consent' => ['nullable', 'in:active,missing'],
            'trashed' => ['nullable', 'in:only'],
        ]);

        $patients = Patient::query()
            ->with('latestConsent')
            ->when(($filters['trashed'] ?? null) === 'only' && $canViewTrashed, fn ($q) => $q->onlyTrashed())
            ->search($filters['search'] ?? null)
            ->when($filters['sex'] ?? null, fn ($q, $sex) => $q->where('sex', $sex))
            ->when($filters['age'] ?? null, fn ($q, $group) => $q->ageGroup($group))
            ->when($filters['referral'] ?? null, fn ($q, $source) => $q->where('referral_source', $source))
            ->when($filters['consent'] ?? null, fn ($q, $consent) => $q->withActiveConsent($consent === 'active'))
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (Patient $patient) => PatientPresenter::row($patient));

        return Inertia::render('patients/index', [
            'patients' => $patients,
            'filters' => [
                'search' => $filters['search'] ?? '',
                'sex' => $filters['sex'] ?? '',
                'age' => $filters['age'] ?? '',
                'referral' => $filters['referral'] ?? '',
                'consent' => $filters['consent'] ?? '',
                'trashed' => $canViewTrashed ? ($filters['trashed'] ?? '') : '',
            ],
            'options' => PatientPresenter::options(),
            'canViewTrashed' => $canViewTrashed,
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', Patient::class);

        return Inertia::render('patients/create', ['options' => PatientPresenter::options()]);
    }

    public function store(PatientRequest $request): RedirectResponse
    {
        $patient = Patient::create($request->validated());

        return redirect()->route('patients.consents.index', $patient)
            ->with('success', "Paciente registrado con la historia {$patient->code}. Ahora registra su consentimiento.");
    }

    public function show(Request $request, Patient $patient): Response
    {
        Gate::authorize('view', $patient);

        // Ley 29733: queda registro de quién consulta la ficha (sin datos del paciente).
        Audit::record('viewed', $patient);

        $patient->load(['creator:id,name', 'editor:id,name', 'latestConsent']);

        return Inertia::render('patients/show', [
            'patient' => PatientPresenter::header($patient),
            'details' => PatientPresenter::detail($patient),
            'can' => [
                'update' => $request->user()->can('update', $patient),
                'delete' => $request->user()->can('delete', $patient),
            ],
        ]);
    }

    public function edit(Patient $patient): Response
    {
        Gate::authorize('update', $patient);

        return Inertia::render('patients/edit', [
            'patient' => PatientPresenter::detail($patient),
            'options' => PatientPresenter::options(),
        ]);
    }

    public function update(PatientRequest $request, Patient $patient): RedirectResponse
    {
        $patient->update($request->validated());

        return redirect()->route('patients.show', $patient)->with('success', 'Datos del paciente actualizados.');
    }

    public function destroy(Patient $patient): RedirectResponse
    {
        Gate::authorize('delete', $patient);

        $patient->delete();

        return redirect()->route('patients.index')->with('success', "Paciente {$patient->code} eliminado. Puede restaurarse desde el filtro \"Eliminados\".");
    }

    public function restore(Patient $patient): RedirectResponse
    {
        Gate::authorize('restore', $patient);

        $patient->restore();

        return redirect()->route('patients.show', $patient)->with('success', "Paciente {$patient->code} restaurado.");
    }
}
