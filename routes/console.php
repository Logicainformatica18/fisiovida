<?php

use App\Support\SchedulerHeartbeat;
use Illuminate\Support\Facades\Schedule;

/*
| En el servidor basta UN cron cada minuto:
|   * * * * * php /ruta/al/proyecto/artisan schedule:run >> /dev/null 2>&1
| Funciona en hosting compartido (Hostinger): no requiere Supervisor.
*/

// Latido para la pantalla Administración > Configuración > Servidor.
Schedule::call(fn () => SchedulerHeartbeat::beat())
    ->everyMinute()
    ->name('scheduler-heartbeat');

// Procesa la cola (miniaturas, etc.) y termina antes del siguiente minuto.
Schedule::command('queue:work --stop-when-empty --max-time=50 --tries=3')
    ->everyMinute()
    ->withoutOverlapping(5);
