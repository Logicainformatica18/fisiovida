<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** auth.user y auth.can que recibe la interfaz según el rol. */
class SharedPermissionsTest extends TestCase
{
    use RefreshDatabase;

    public static function roles(): array
    {
        return [
            'admin' => ['admin', true, true],
            'fisioterapeuta' => ['fisioterapeuta', false, true],
            'recepcion' => ['recepcion', false, false],
        ];
    }

    #[DataProvider('roles')]
    public function test_permissions_are_shared_per_role(string $role, bool $isAdmin, bool $clinical): void
    {
        $user = User::factory()->{$role}()->create();

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertInertia(fn (Assert $page) => $page
                ->where('auth.user.role', $role)
                ->where('auth.can.manageUsers', $isAdmin)
                ->where('auth.can.manageSettings', $isAdmin)
                ->where('auth.can.viewAudit', $isAdmin)
                ->where('auth.can.viewClinical', $clinical)
                ->where('auth.can.manageCatalog', $isAdmin)
                ->missing('auth.user.password')
                ->missing('auth.user.remember_token'));
    }

    public function test_forbidden_pages_render_the_spanish_error_page(): void
    {
        $this->actingAs(User::factory()->recepcion()->create())
            ->get(route('admin.users.index'))
            ->assertForbidden()
            ->assertInertia(fn (Assert $page) => $page->component('errors/error')->where('status', 403));
    }
}
