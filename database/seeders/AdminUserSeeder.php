<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Crea (o actualiza) el administrador inicial con los datos de .env:
 * ADMIN_NAME, ADMIN_EMAIL y ADMIN_PASSWORD. Nunca hay credenciales en el código.
 */
class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $email = config('fisiovida.admin.email');
        $password = config('fisiovida.admin.password');

        if (! $email || ! $password) {
            throw new RuntimeException('Define ADMIN_EMAIL y ADMIN_PASSWORD en .env antes de ejecutar el seeder.');
        }

        if (mb_strlen($password) < 12) {
            throw new RuntimeException('ADMIN_PASSWORD debe tener al menos 12 caracteres.');
        }

        $user = User::firstOrNew(['email' => mb_strtolower($email)]);
        $user->name = config('fisiovida.admin.name') ?: 'Administrador';
        $user->role = Role::Admin;
        $user->attends_patients = $user->exists ? $user->attends_patients : true;
        $user->is_active = true;

        // Solo se fija la contraseña al crearlo: volver a sembrar no pisa un cambio posterior.
        if (! $user->exists) {
            $user->password = $password;
        }

        $user->email_verified_at ??= now();
        $user->save();

        $this->command?->info("Administrador listo: {$user->email}");
    }
}
