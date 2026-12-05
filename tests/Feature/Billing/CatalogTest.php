<?php

namespace Tests\Feature\Billing;

use App\Models\PackagePlan;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_admin_manages_the_catalog(): void
    {
        $service = Service::factory()->create();

        foreach ([User::factory()->fisioterapeuta()->create(), User::factory()->recepcion()->create()] as $user) {
            $this->actingAs($user)->get(route('admin.catalog.index'))->assertForbidden();
            $this->actingAs($user)->post(route('admin.catalog.services.store'), ['name' => 'X', 'duration_minutes' => 60, 'price' => '10'])->assertForbidden();
            $this->actingAs($user)->put(route('admin.catalog.services.update', $service), ['name' => 'X', 'duration_minutes' => 60, 'price' => '10'])->assertForbidden();
            $this->actingAs($user)->post(route('admin.catalog.plans.store'), [])->assertForbidden();
        }

        $this->actingAs(User::factory()->admin()->create())->get(route('admin.catalog.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('admin/catalog/index')->has('services', 1));
    }

    public function test_admin_creates_services_with_prices_in_cents(): void
    {
        $this->actingAs(User::factory()->admin()->create())->post(route('admin.catalog.services.store'), [
            'name' => 'Sesión de fisioterapia', 'duration_minutes' => 45, 'price' => '85.50', 'color' => '#22c55e', 'is_active' => true,
        ])->assertSessionHasNoErrors();

        $service = Service::sole();
        $this->assertSame(8550, $service->price_cents);
        $this->assertSame(45, $service->duration_minutes);
    }

    public function test_service_validation(): void
    {
        $this->actingAs(User::factory()->admin()->create())->post(route('admin.catalog.services.store'), [
            'name' => '', 'duration_minutes' => 2, 'price' => '10.555', 'color' => 'rojo',
        ])->assertSessionHasErrors(['name', 'duration_minutes', 'price', 'color']);
    }

    public function test_admin_creates_and_deactivates_plans(): void
    {
        $admin = User::factory()->admin()->create();
        $service = Service::factory()->create();

        $this->actingAs($admin)->post(route('admin.catalog.plans.store'), [
            'name' => 'Paquete 10', 'service_id' => $service->id, 'sessions' => 10, 'price' => '700', 'validity_days' => 90, 'is_active' => true,
        ])->assertSessionHasNoErrors();

        $plan = PackagePlan::sole();
        $this->assertSame(70000, $plan->price_cents);

        $this->actingAs($admin)->put(route('admin.catalog.plans.update', $plan), [
            'name' => 'Paquete 10', 'service_id' => $service->id, 'sessions' => 10, 'price' => '650', 'validity_days' => '', 'is_active' => false,
        ])->assertSessionHasNoErrors();

        $plan->refresh();
        $this->assertFalse($plan->is_active);
        $this->assertNull($plan->validity_days);
        $this->assertSame(65000, $plan->price_cents);
    }
}
