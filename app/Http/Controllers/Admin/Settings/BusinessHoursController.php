<?php

namespace App\Http\Controllers\Admin\Settings;

use App\Http\Controllers\Controller;
use App\Models\BusinessHour;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Validator;
use Inertia\Inertia;
use Inertia\Response;

/** Horario de atención semanal. */
class BusinessHoursController extends Controller
{
    public function edit(): Response
    {
        Gate::authorize('manage-settings');

        $hours = BusinessHour::query()->orderBy('day_of_week')->get()->map(fn (BusinessHour $hour) => [
            'day_of_week' => $hour->day_of_week,
            'day_name' => BusinessHour::DAY_NAMES[$hour->day_of_week],
            'is_open' => $hour->is_open,
            'opens_at' => BusinessHour::shortTime($hour->opens_at) ?? '',
            'closes_at' => BusinessHour::shortTime($hour->closes_at) ?? '',
        ]);

        return Inertia::render('admin/settings/hours', ['hours' => $hours]);
    }

    public function update(Request $request): RedirectResponse
    {
        Gate::authorize('manage-settings');

        $validator = validator($request->all(), [
            'hours' => ['required', 'array', 'size:7'],
            'hours.*.day_of_week' => ['required', 'integer', 'between:1,7', 'distinct'],
            'hours.*.is_open' => ['required', 'boolean'],
            'hours.*.opens_at' => ['nullable', 'required_if_accepted:hours.*.is_open', 'date_format:H:i'],
            'hours.*.closes_at' => ['nullable', 'required_if_accepted:hours.*.is_open', 'date_format:H:i'],
        ], attributes: [
            'hours.*.opens_at' => 'la hora de apertura',
            'hours.*.closes_at' => 'la hora de cierre',
        ]);

        $validator->after(function (Validator $validator) {
            foreach ($validator->getData()['hours'] ?? [] as $index => $day) {
                if (! empty($day['is_open']) && ! empty($day['opens_at']) && ! empty($day['closes_at'])
                    && $day['closes_at'] <= $day['opens_at']) {
                    $validator->errors()->add("hours.{$index}.closes_at", 'La hora de cierre debe ser posterior a la de apertura.');
                }
            }
        });

        $validated = $validator->validate();

        DB::transaction(function () use ($validated) {
            foreach ($validated['hours'] as $day) {
                $open = (bool) $day['is_open'];

                BusinessHour::query()->where('day_of_week', $day['day_of_week'])->firstOrFail()->update([
                    'is_open' => $open,
                    'opens_at' => $open ? $day['opens_at'].':00' : null,
                    'closes_at' => $open ? $day['closes_at'].':00' : null,
                ]);
            }
        });

        return back()->with('success', 'Horario de atención guardado.');
    }
}
