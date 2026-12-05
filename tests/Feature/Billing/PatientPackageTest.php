<?php

namespace Tests\Feature\Billing;

use App\Enums\PackageStatus;
use App\Models\PackagePlan;
use App\Models\PackageUsage;
use App\Models\Patient;
use App\Models\PatientPackage;
use App\Models\User;
use App\Support\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PatientPackageTest extends TestCase
{
    use RefreshDatabase;

    public function test_reception_sells_a_package_as_a_snapshot_of_the_plan(): void
    {
        $plan = PackagePlan::factory()->create(['sessions' => 10, 'price_cents' => 70000, 'validity_days' => 90]);
        $patient = Patient::factory()->create();

        $this->actingAs(User::factory()->recepcion()->create())->post(route('patients.packages.store', $patient), [
            'package_plan_id' => $plan->id, 'purchased_on' => today()->toDateString(),
        ])->assertSessionHasNoErrors();

        $package = PatientPackage::sole();
        $this->assertSame(10, $package->sessions_total);
        $this->assertSame(70000, $package->total_cents);
        $this->assertSame(today()->addDays(90)->toDateString(), $package->expires_on->toDateString());

        $plan->update(['price_cents' => 99900, 'sessions' => 5]);
        $this->assertSame(70000, $package->fresh()->total_cents);
        $this->assertSame(10, $package->fresh()->sessions_total);
    }

    public function test_inactive_plans_cannot_be_sold(): void
    {
        $plan = PackagePlan::factory()->create(['is_active' => false]);

        $this->actingAs(User::factory()->recepcion()->create())->post(route('patients.packages.store', Patient::factory()->create()), [
            'package_plan_id' => $plan->id, 'purchased_on' => today()->toDateString(),
        ])->assertSessionHasErrors('package_plan_id');
    }

    public function test_sessions_are_consumed_until_exhausted(): void
    {
        $package = PatientPackage::factory()->create(['sessions_total' => 2]);
        $user = User::factory()->recepcion()->create();
        $url = route('patients.packages.use', [$package->patient, $package]);

        $this->actingAs($user)->post($url, ['used_on' => today()->toDateString()])->assertSessionHasNoErrors();
        $this->actingAs($user)->post($url, ['used_on' => today()->toDateString(), 'note' => 'Sesión 2'])->assertSessionHasNoErrors();

        $package->refresh();
        $this->assertSame(0, $package->remainingSessions());
        $this->assertSame(PackageStatus::Agotado, $package->status());

        $this->actingAs($user)->post($url, ['used_on' => today()->toDateString()])->assertForbidden();
        $this->assertSame(2, PackageUsage::count());
    }

    public function test_expired_package_cannot_be_used_until_admin_extends_it(): void
    {
        $package = PatientPackage::factory()->expired()->create();
        $this->assertSame(PackageStatus::Vencido, $package->status());

        $reception = User::factory()->recepcion()->create();
        $this->actingAs($reception)->post(route('patients.packages.use', [$package->patient, $package]), ['used_on' => today()->toDateString()])->assertForbidden();
        $this->actingAs($reception)->post(route('patients.packages.extend', [$package->patient, $package]), ['expires_on' => today()->addMonth()->toDateString(), 'reason' => 'x'])->assertForbidden();

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->post(route('patients.packages.extend', [$package->patient, $package]), [
            'expires_on' => today()->subDay()->toDateString(), 'reason' => 'Viaje',
        ])->assertSessionHasErrors('expires_on');

        $this->actingAs($admin)->post(route('patients.packages.extend', [$package->patient, $package]), [
            'expires_on' => today()->addMonth()->toDateString(), 'reason' => 'Viaje del paciente',
        ])->assertSessionHasNoErrors();

        $package->refresh();
        $this->assertSame(PackageStatus::Activo, $package->status());
        $this->assertSame('Viaje del paciente', $package->extensions()->sole()->reason);
        $this->actingAs($reception)->post(route('patients.packages.use', [$package->patient, $package]), ['used_on' => today()->toDateString()])->assertSessionHasNoErrors();
    }

    public function test_only_admin_reverts_usages_and_cancels(): void
    {
        $package = PatientPackage::factory()->create();
        $usage = $package->allUsages()->create(['used_on' => today()->toDateString()]);
        $reception = User::factory()->recepcion()->create();
        $admin = User::factory()->admin()->create();

        $this->actingAs($reception)->post(route('patients.packages.revert', [$package->patient, $package, $usage]), ['reason' => 'x'])->assertForbidden();
        $this->actingAs($admin)->post(route('patients.packages.revert', [$package->patient, $package, $usage]), ['reason' => 'No asistió'])->assertSessionHasNoErrors();
        $this->assertSame(10, $package->fresh()->remainingSessions());
        $this->assertNotNull($usage->fresh()->reverted_at);

        $this->actingAs($reception)->post(route('patients.packages.cancel', [$package->patient, $package]), ['reason' => 'x'])->assertForbidden();
        $this->actingAs($admin)->post(route('patients.packages.cancel', [$package->patient, $package]), ['reason' => ''])->assertSessionHasErrors('reason');
        $this->actingAs($admin)->post(route('patients.packages.cancel', [$package->patient, $package]), ['reason' => 'Devolución'])->assertSessionHasNoErrors();
        $this->assertSame(PackageStatus::Anulado, $package->fresh()->status());
    }

    public function test_usage_date_cannot_precede_purchase(): void
    {
        $package = PatientPackage::factory()->create(['purchased_on' => today()->subDays(5)->toDateString()]);

        $this->actingAs(User::factory()->fisioterapeuta()->create())
            ->post(route('patients.packages.use', [$package->patient, $package]), ['used_on' => today()->subDays(6)->toDateString()])
            ->assertSessionHasErrors('used_on');
    }

    public function test_packages_tab_is_visible_to_every_role(): void
    {
        $package = PatientPackage::factory()->create();
        PackagePlan::factory()->create();

        $this->actingAs(User::factory()->recepcion()->create())->get(route('patients.packages.index', $package->patient))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('patients/packages')
                ->has('packages', 1)
                ->where('packages.0.sessions_remaining', 10)
                ->where('packages.0.status', 'activo')
                ->where('packages.0.can.cancel', false)
                ->has('plans', 1));
    }

    public function test_money_helper(): void
    {
        $this->assertSame(12050, Money::toCents('120.5'));
        $this->assertSame(10, Money::toCents('0.10'));
        $this->assertSame(123456, Money::toCents('1,234.56'));
        $this->assertSame('S/ 1,234.50', Money::format(123450));
    }
}
