<?php

namespace App\Http\Controllers\Admin\Settings;

use App\Http\Controllers\Controller;
use App\Models\ConsentTemplate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Plantilla del consentimiento. Nunca se edita una versión publicada:
 * cada cambio es una versión nueva que pasa a ser la vigente.
 */
class ConsentTemplateController extends Controller
{
    public function index(): Response
    {
        Gate::authorize('manage-settings');

        $templates = ConsentTemplate::query()->withCount('consents')->orderByDesc('id')->get();
        $current = $templates->firstWhere('is_current', true);

        return Inertia::render('admin/settings/consent', [
            'current' => $current ? [
                'id' => $current->id,
                'version' => $current->version,
                'title' => $current->title,
                'rendered' => $current->renderBody(),
                'published_at' => $current->published_at->toIso8601String(),
                'consents_count' => $current->consents_count,
            ] : null,
            'history' => $templates->map(fn (ConsentTemplate $t) => [
                'id' => $t->id,
                'version' => $t->version,
                'title' => $t->title,
                'is_current' => $t->is_current,
                'published_at' => $t->published_at->toIso8601String(),
                'consents_count' => $t->consents_count,
            ]),
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('manage-settings');

        $current = ConsentTemplate::current();

        return Inertia::render('admin/settings/consent-create', [
            'base' => [
                'title' => $current?->title ?? 'Consentimiento para el tratamiento de datos personales y de salud',
                'body' => $current?->body ?? '',
                'version' => $current?->version,
            ],
            'suggestedVersion' => $this->nextVersion($current?->version),
            'placeholders' => collect(ConsentTemplate::PLACEHOLDERS)->map(fn ($label, $key) => ['key' => $key, 'label' => $label])->values(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('manage-settings');

        $validated = $request->validate([
            'version' => ['required', 'string', 'max:20', 'regex:/^\d+\.\d+$/', Rule::unique('consent_templates', 'version')],
            'title' => ['required', 'string', 'max:200'],
            'body' => ['required', 'string', 'min:100', 'max:30000'],
        ], [
            'version.regex' => 'La versión debe tener el formato número.número (por ejemplo 1.1).',
            'version.unique' => 'Esa versión ya existe.',
        ], [
            'version' => 'la versión',
            'title' => 'el título',
            'body' => 'el texto',
        ]);

        DB::transaction(function () use ($validated) {
            ConsentTemplate::query()->where('is_current', true)->get()->each->update(['is_current' => false]);
            ConsentTemplate::create([...$validated, 'is_current' => true, 'published_at' => now()]);
        });

        return redirect()->route('admin.settings.consent')
            ->with('success', "Versión {$validated['version']} publicada. Los consentimientos firmados antes siguen siendo válidos.");
    }

    private function nextVersion(?string $version): string
    {
        if (! $version || ! preg_match('/^(\d+)\.(\d+)$/', $version, $m)) {
            return '1.0';
        }

        return $m[1].'.'.((int) $m[2] + 1);
    }
}
