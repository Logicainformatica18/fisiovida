<?php

namespace App\Http\Controllers\Admin\Settings;

use App\Http\Controllers\Controller;
use App\Models\ClinicClosure;
use App\Support\PeruHolidays;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Feriados y días de cierre de la clínica. */
class ClinicClosureController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('manage-settings');

        $year = (int) $request->integer('year', now()->year);
        $year = max(2000, min(2100, $year));

        $closures = ClinicClosure::query()
            ->whereYear('date', $year)
            ->orderBy('date')
            ->get()
            ->map(fn (ClinicClosure $closure) => [
                'id' => $closure->id,
                'date' => $closure->date->toDateString(),
                'reason' => $closure->reason,
                'is_past' => $closure->date->isBefore(today()),
            ]);

        return Inertia::render('admin/settings/closures', [
            'closures' => $closures,
            'year' => $year,
            'loadableYears' => $this->loadableYears(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('manage-settings');

        $validated = $request->validate([
            'date' => ['required', 'date_format:Y-m-d', Rule::unique('clinic_closures', 'date')],
            'reason' => ['required', 'string', 'max:150'],
        ], [
            'date.unique' => 'Ya hay un feriado o cierre registrado en esa fecha.',
        ], [
            'date' => 'la fecha',
            'reason' => 'el motivo',
        ]);

        ClinicClosure::create($validated);

        return back()->with('success', 'Cierre registrado.');
    }

    public function destroy(ClinicClosure $closure): RedirectResponse
    {
        Gate::authorize('manage-settings');

        $closure->delete();

        return back()->with('success', 'Cierre eliminado.');
    }

    /** Carga los feriados nacionales del año elegido sin duplicar fechas existentes. */
    public function loadNational(Request $request): RedirectResponse
    {
        Gate::authorize('manage-settings');

        $year = (int) $request->validate([
            'year' => ['required', 'integer', Rule::in($this->loadableYears())],
        ], attributes: ['year' => 'el año'])['year'];

        $holidays = PeruHolidays::forYear($year);

        $existing = ClinicClosure::query()
            ->whereIn('date', array_keys($holidays))
            ->get()
            ->map(fn (ClinicClosure $closure) => $closure->date->toDateString())
            ->all();

        $added = 0;
        DB::transaction(function () use ($holidays, $existing, &$added) {
            foreach ($holidays as $date => $reason) {
                if (! in_array($date, $existing, true)) {
                    ClinicClosure::create(['date' => $date, 'reason' => $reason]);
                    $added++;
                }
            }
        });

        $skipped = count($holidays) - $added;
        $message = $added === 0
            ? "Los feriados nacionales de {$year} ya estaban registrados."
            : "Se agregaron {$added} feriados de {$year}".($skipped > 0 ? " ({$skipped} ya existían)." : '.');

        return redirect()->route('admin.settings.closures', ['year' => $year])->with('success', $message);
    }

    /** @return list<int> */
    private function loadableYears(): array
    {
        return [now()->year, now()->year + 1];
    }
}
