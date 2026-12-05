<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Datos FICTICIOS para probar en local. Nunca se ejecuta en producción
 * (DatabaseSeeder solo lo llama con APP_ENV=local).
 * Contraseña de todos los usuarios demo: Demo12345678
 */
class DemoSeeder extends Seeder
{
    public const PASSWORD = 'Demo12345678';

    public function run(): void
    {
        $users = [
            ['name' => 'Lucía Paredes (demo)', 'email' => 'fisio1@fisiovida.test', 'role' => Role::Fisioterapeuta, 'agenda_color' => '#0ea5e9'],
            ['name' => 'Diego Ramírez (demo)', 'email' => 'fisio2@fisiovida.test', 'role' => Role::Fisioterapeuta, 'agenda_color' => '#22c55e'],
            ['name' => 'Rosa Quispe (demo)', 'email' => 'recepcion@fisiovida.test', 'role' => Role::Recepcion, 'agenda_color' => null],
        ];

        foreach ($users as $data) {
            $user = User::firstOrNew(['email' => $data['email']]);
            $user->fill($data);
            if (! $user->exists) {
                $user->password = self::PASSWORD;
                $user->email_verified_at = now();
            }
            $user->save();
        }

        $this->command?->info('Usuarios demo listos (contraseña: '.self::PASSWORD.').');

        // 30 pacientes ficticios: con y sin consentimiento, algunos menores.
        if (Patient::withTrashed()->count() === 0) {
            Patient::factory()->count(18)->withConsent()->create();
            Patient::factory()->count(3)->withConsent(media: false)->create();
            Patient::factory()->count(4)->minor()->withConsent()->create();
            Patient::factory()->count(4)->create();
            Patient::factory()->minor()->create();

            $this->command?->info('30 pacientes demo creados.');
        }
    }
}
