<?php

namespace App\Providers;

use App\Models\Appointment;
use App\Models\Assessment;
use App\Models\BusinessHour;
use App\Models\ClinicalRecord;
use App\Models\ClinicalRevision;
use App\Models\ClinicClosure;
use App\Models\ConsentTemplate;
use App\Models\Discount;
use App\Models\DiscountApplication;
use App\Models\PackagePlan;
use App\Models\PackageUsage;
use App\Models\Patient;
use App\Models\PatientBackground;
use App\Models\PatientConsent;
use App\Models\PatientMedia;
use App\Models\PatientPackage;
use App\Models\Payment;
use App\Models\ProgressNote;
use App\Models\Service;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        $this->registerAuditColumnsMacro();
        $this->registerMorphMap();
        $this->registerAuthorization();
        $this->registerAuthAuditListeners();

        // Misma política de contraseñas en toda la app (también en usuario:crear).
        Password::defaults(fn () => Password::min(12)->letters()->numbers());

        // Correo de "recuperar contraseña" en español.
        ResetPassword::toMailUsing(function ($notifiable, string $token) {
            $url = url(route('password.reset', [
                'token' => $token,
                'email' => $notifiable->getEmailForPasswordReset(),
            ], false));

            $minutes = config('auth.passwords.'.config('auth.defaults.passwords').'.expire');

            return (new MailMessage)
                ->subject('Restablecer tu contraseña - '.config('app.name'))
                ->greeting('¡Hola!')
                ->line('Recibimos una solicitud para restablecer la contraseña de tu cuenta.')
                ->action('Restablecer contraseña', $url)
                ->line("Este enlace expirará en {$minutes} minutos.")
                ->line('Si no solicitaste este cambio, puedes ignorar este mensaje.')
                ->salutation('Saludos, '.config('app.name'));
        });
    }

    /** $table->auditColumns(): created_by y updated_by (FK a users). */
    private function registerAuditColumnsMacro(): void
    {
        Blueprint::macro('auditColumns', function () {
            /** @var Blueprint $this */
            $this->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $this->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
        });
    }

    /**
     * Alias cortos en las columnas *_type (auditoría, relaciones polimórficas).
     * enforceMorphMap obliga a registrar aquí cada modelo nuevo.
     */
    private function registerMorphMap(): void
    {
        Relation::enforceMorphMap([
            'user' => User::class,
            'business_hour' => BusinessHour::class,
            'clinic_closure' => ClinicClosure::class,
            'patient' => Patient::class,
            'patient_consent' => PatientConsent::class,
            'consent_template' => ConsentTemplate::class,
            'patient_background' => PatientBackground::class,
            'clinical_record' => ClinicalRecord::class,
            'assessment' => Assessment::class,
            'clinical_revision' => ClinicalRevision::class,
            'patient_media' => PatientMedia::class,
            'progress_note' => ProgressNote::class,
            'service' => Service::class,
            'package_plan' => PackagePlan::class,
            'patient_package' => PatientPackage::class,
            'package_usage' => PackageUsage::class,
            'discount' => Discount::class,
            'appointment' => Appointment::class,
            'payment' => Payment::class,
            'discount_application' => DiscountApplication::class,
        ]);
    }

    private function registerAuthorization(): void
    {
        Gate::define('manage-settings', fn (User $user) => $user->isAdmin());
        Gate::define('view-audit', fn (User $user) => $user->isAdmin());
        Gate::define('manage-catalog', fn (User $user) => $user->isAdmin());
        Gate::define('view-clinical', fn (User $user) => $user->canSeeClinicalData());
    }

    private function registerAuthAuditListeners(): void
    {
        Event::listen(Login::class, fn (Login $event) => Audit::record('login', userId: $event->user->getAuthIdentifier()));

        Event::listen(Logout::class, function (Logout $event) {
            if ($event->user) {
                Audit::record('logout', userId: $event->user->getAuthIdentifier());
            }
        });

        // Guarda el correo intentado (dato del personal, no del paciente), nunca la contraseña.
        Event::listen(Failed::class, fn (Failed $event) => Audit::record(
            'login_failed',
            meta: ['email' => mb_substr((string) ($event->credentials['email'] ?? ''), 0, 255)],
            userId: $event->user?->getAuthIdentifier(),
        ));
    }
}
