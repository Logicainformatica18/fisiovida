<?php

namespace App\Http\Controllers\Admin\Settings;

use App\Http\Controllers\Controller;
use App\Support\SchedulerHeartbeat;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/** Límites de PHP del servidor, estado del cron y de la cola (solo lectura). */
class ServerStatusController extends Controller
{
    public function show(): Response
    {
        Gate::authorize('manage-settings');

        $imageMb = (int) config('fisiovida.media.max_image_mb');
        $videoMb = (int) config('fisiovida.media.max_video_mb');
        $neededBytes = max($imageMb, $videoMb) * 1024 * 1024;

        $upload = self::iniBytes('upload_max_filesize');
        $post = self::iniBytes('post_max_size');

        $lastRun = SchedulerHeartbeat::lastRun();

        return Inertia::render('admin/settings/server', [
            'php' => [
                'version' => PHP_VERSION,
                'upload_max_filesize' => ini_get('upload_max_filesize'),
                'post_max_size' => ini_get('post_max_size'),
                'memory_limit' => ini_get('memory_limit'),
                'max_execution_time' => ini_get('max_execution_time'),
            ],
            'media' => [
                'max_image_mb' => $imageMb,
                'max_video_mb' => $videoMb,
                // post_max_size debe ser mayor que el archivo (incluye el resto del formulario).
                'upload_ok' => self::fits($upload, $neededBytes),
                'post_ok' => self::fits($post, $neededBytes + 1024 * 1024),
            ],
            'extensions' => [
                'gd' => extension_loaded('gd'),
                'gd_webp' => function_exists('imagewebp'),
                'exif' => extension_loaded('exif'),
                'fileinfo' => extension_loaded('fileinfo'),
            ],
            'scheduler' => [
                'last_run' => $lastRun?->toIso8601String(),
                'ok' => $lastRun !== null && $lastRun->greaterThan(now()->subMinutes(5)),
            ],
            'queue' => [
                'pending' => DB::table(config('queue.connections.database.table', 'jobs'))->count(),
                'failed' => DB::table(config('queue.failed.table', 'failed_jobs'))->count(),
            ],
        ]);
    }

    /** null = sin límite. */
    private static function fits(?int $limit, int $needed): bool
    {
        return $limit === null || $limit >= $needed;
    }

    /** Convierte "128M", "1G"… a bytes. 0 o -1 = sin límite (null). */
    public static function iniBytes(string $key): ?int
    {
        $value = trim((string) ini_get($key));
        if ($value === '' || $value === '0' || $value === '-1') {
            return null;
        }

        $number = (int) $value;

        return match (strtoupper(substr($value, -1))) {
            'G' => $number * 1024 ** 3,
            'M' => $number * 1024 ** 2,
            'K' => $number * 1024,
            default => $number,
        };
    }
}
