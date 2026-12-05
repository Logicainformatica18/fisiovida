<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;

/**
 * Archivos de pacientes en el disco PRIVADO "clinic".
 * - Nombres aleatorios (ULID): nunca el nombre original ni datos del paciente.
 * - Se entregan solo por rutas con firma temporal + sesión + Policy.
 */
class PrivateFiles
{
    public const DISK = 'clinic';

    /** Guarda el archivo y devuelve su ruta relativa dentro del disco. */
    public static function store(UploadedFile $file, string $directory): string
    {
        $extension = strtolower($file->guessExtension() ?: $file->getClientOriginalExtension());
        $name = Str::lower((string) Str::ulid()).'.'.$extension;

        return Storage::disk(self::DISK)->putFileAs($directory, $file, $name);
    }

    public static function delete(?string $path): void
    {
        if ($path) {
            Storage::disk(self::DISK)->delete($path);
        }
    }

    /** URL firmada que caduca (config fisiovida.media.url_ttl_minutes). */
    public static function signedUrl(string $route, array $parameters): string
    {
        return URL::temporarySignedRoute(
            $route,
            now()->addMinutes((int) config('fisiovida.media.url_ttl_minutes', 30)),
            $parameters,
        );
    }

    /**
     * Respuesta para ver el archivo en el navegador. BinaryFileResponse admite
     * peticiones parciales (Range), necesarias para adelantar videos.
     */
    public static function response(string $path, string $downloadName, ?string $mime = null, bool $attachment = false): BinaryFileResponse
    {
        $response = new BinaryFileResponse(Storage::disk(self::DISK)->path($path));
        $response->setContentDisposition(
            $attachment ? ResponseHeaderBag::DISPOSITION_ATTACHMENT : ResponseHeaderBag::DISPOSITION_INLINE,
            $downloadName,
            Str::ascii($downloadName),
        );
        $response->headers->set('Cache-Control', 'private, no-store, max-age=0');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        if ($mime) {
            $response->headers->set('Content-Type', $mime);
        }

        return $response;
    }
}
