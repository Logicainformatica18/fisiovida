<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

class AdminUserSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_the_admin_from_config(): void
    {
        config(['fisiovida.admin' => ['name' => 'Admin Clínica', 'email' => 'Admin@FisioVida.test', 'password' => 'clave-segura-123']]);

        $this->seed(AdminUserSeeder::class);

        $user = User::where('email', 'admin@fisiovida.test')->firstOrFail();
        $this->assertSame('Admin Clínica', $user->name);
        $this->assertTrue(Hash::check('clave-segura-123', $user->password));
        $this->assertNotNull($user->email_verified_at);
    }

    public function test_reseeding_does_not_overwrite_a_changed_password(): void
    {
        config(['fisiovida.admin' => ['name' => 'Admin', 'email' => 'admin@fisiovida.test', 'password' => 'clave-segura-123']]);
        $this->seed(AdminUserSeeder::class);

        User::where('email', 'admin@fisiovida.test')->update(['password' => Hash::make('otra-clave-456789')]);
        $this->seed(AdminUserSeeder::class);

        $this->assertTrue(Hash::check('otra-clave-456789', User::first()->password));
        $this->assertSame(1, User::count());
    }

    public function test_it_fails_without_credentials(): void
    {
        config(['fisiovida.admin' => ['name' => null, 'email' => null, 'password' => null]]);

        $this->expectException(RuntimeException::class);
        $this->seed(AdminUserSeeder::class);
    }
}
