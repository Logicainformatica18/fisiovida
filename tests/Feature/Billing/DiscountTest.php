<?php

namespace Tests\Feature\Billing;

use App\Enums\DiscountType;
use App\Models\Discount;
use App\Models\DiscountApplication;
use App\Models\PackagePlan;
use App\Models\Patient;
use App\Models\PatientPackage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DiscountTest extends TestCase
{
    use RefreshDatabase;

    private function sell(User $user, array $discount, int $priceCents = 70000)
    {
        $plan = PackagePlan::factory()->create(['price_cents' => $priceCents]);

        return $this->actingAs($user)->post(route('patients.packages.store', Patient::factory()->create()), [
            'package_plan_id' => $plan->id,
            'purchased_on' => today()->toDateString(),
            ...$discount,
        ]);
    }

    public function test_only_admin_manages_discounts(): void
    {
        $data = ['name' => 'Adulto mayor', 'type' => 'porcentaje', 'value' => '15', 'valid_from' => today()->toDateString(), 'is_active' => true];

        $this->actingAs(User::factory()->recepcion()->create())->post(route('admin.catalog.discounts.store'), $data)->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->post(route('admin.catalog.discounts.store'), $data)->assertSessionHasNoErrors();

        $this->assertSame(15, Discount::sole()->value);
    }

    public function test_discount_validation(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('admin.catalog.discounts.store'), [
            'name' => 'X', 'type' => 'porcentaje', 'value' => '150', 'valid_from' => today()->toDateString(),
        ])->assertSessionHasErrors('value');

        $this->actingAs($admin)->post(route('admin.catalog.discounts.store'), [
            'name' => 'X', 'type' => 'monto', 'value' => '20.50', 'valid_from' => today()->toDateString(), 'valid_until' => today()->subDay()->toDateString(),
        ])->assertSessionHasErrors('valid_until');

        $this->actingAs($admin)->post(route('admin.catalog.discounts.store'), [
            'name' => 'Convenio', 'type' => 'monto', 'value' => '20.50', 'valid_from' => today()->toDateString(),
        ])->assertSessionHasNoErrors();
        $this->assertSame(2050, Discount::sole()->value);
    }

    public function test_any_role_applies_a_predefined_discount_and_it_is_recorded(): void
    {
        $discount = Discount::factory()->create(['value' => 10]);
        $reception = User::factory()->recepcion()->create();

        $this->sell($reception, ['discount_id' => $discount->id])->assertSessionHasNoErrors();

        $package = PatientPackage::sole();
        $this->assertSame(7000, $package->discount_cents);
        $this->assertSame(63000, $package->total_cents);

        $application = DiscountApplication::sole();
        $this->assertSame($reception->id, $application->applied_by);
        $this->assertSame($discount->id, $application->discount_id);
        $this->assertTrue($application->discountable->is($package));
    }

    public function test_expired_or_inactive_discounts_are_rejected(): void
    {
        $expired = Discount::factory()->create(['valid_from' => today()->subMonths(2)->toDateString(), 'valid_until' => today()->subDay()->toDateString()]);
        $future = Discount::factory()->create(['valid_from' => today()->addDay()->toDateString()]);
        $inactive = Discount::factory()->create(['is_active' => false]);
        $user = User::factory()->recepcion()->create();

        foreach ([$expired, $future, $inactive] as $d) {
            $this->sell($user, ['discount_id' => $d->id])->assertSessionHasErrors('discount_id');
        }
        $this->assertSame(0, PatientPackage::count());
    }

    public function test_manual_discounts_are_admin_only_and_need_a_reason(): void
    {
        $this->sell(User::factory()->fisioterapeuta()->create(), [
            'manual_discount_type' => 'monto', 'manual_discount_value' => '50', 'discount_reason' => 'Amigo',
        ])->assertSessionHasErrors('manual_discount_type');

        $admin = User::factory()->admin()->create();
        $this->sell($admin, ['manual_discount_type' => 'monto', 'manual_discount_value' => '50'])->assertSessionHasErrors('discount_reason');
        $this->sell($admin, ['manual_discount_type' => 'monto', 'manual_discount_value' => '50', 'discount_reason' => 'Caso social'])->assertSessionHasNoErrors();

        $application = DiscountApplication::sole();
        $this->assertNull($application->discount_id);
        $this->assertSame(5000, $application->amount_cents);
        $this->assertSame('Caso social', $application->reason);
        $this->assertSame(65000, PatientPackage::sole()->total_cents);
    }

    public function test_cannot_combine_predefined_and_manual(): void
    {
        $discount = Discount::factory()->create();

        $this->sell(User::factory()->admin()->create(), [
            'discount_id' => $discount->id, 'manual_discount_type' => 'porcentaje', 'manual_discount_value' => '5', 'discount_reason' => 'x',
        ])->assertSessionHasErrors('manual_discount_type');
    }

    public function test_fixed_discount_never_exceeds_price(): void
    {
        $this->assertSame(3000, DiscountType::Monto->amountFor(5000, 3000));
        $this->assertSame(1050, DiscountType::Porcentaje->amountFor(15, 7000));

        $discount = Discount::factory()->fixed(100000)->create();
        $this->sell(User::factory()->recepcion()->create(), ['discount_id' => $discount->id], 30000)->assertSessionHasNoErrors();
        $this->assertSame(0, PatientPackage::sole()->total_cents);
    }

    public function test_sell_form_lists_only_available_discounts(): void
    {
        Discount::factory()->create(['name' => 'Vigente']);
        Discount::factory()->create(['name' => 'Inactivo', 'is_active' => false]);
        $patient = Patient::factory()->create();

        $this->actingAs(User::factory()->recepcion()->create())->get(route('patients.packages.index', $patient))
            ->assertInertia(fn (Assert $page) => $page->has('discounts', 1)->where('discounts.0.label', 'Vigente (10 %)')->where('can.manualDiscount', false));
    }
}
