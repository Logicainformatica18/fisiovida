<?php

namespace App\Jobs;

use App\Models\PatientMedia;
use App\Support\PrivateFiles;
use GdImage;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Miniatura WebP de una foto con GD (se ejecuta en la cola del cron).
 * Los videos no tienen miniatura (sin ffmpeg en hosting compartido).
 */
class GenerateMediaThumbnail implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public function __construct(public int $mediaId) {}

    public function handle(): void
    {
        $media = PatientMedia::withTrashed()->find($this->mediaId);
        if (! $media || $media->thumbnail_status === PatientMedia::THUMB_READY) {
            return;
        }

        if (! $media->isImage()) {
            $this->finish($media, PatientMedia::THUMB_NONE);

            return;
        }

        try {
            $this->generate($media);
        } catch (Throwable $e) {
            // Sin datos del paciente en el log: solo el id técnico.
            Log::warning('No se pudo generar la miniatura', ['media_id' => $media->id, 'error' => class_basename($e)]);
            $this->finish($media, PatientMedia::THUMB_FAILED);
        }
    }

    private function generate(PatientMedia $media): void
    {
        $disk = Storage::disk(PrivateFiles::DISK);
        $source = $disk->path($media->path);

        $info = @getimagesize($source);
        if (! $info) {
            $this->finish($media, PatientMedia::THUMB_FAILED);

            return;
        }

        [$width, $height] = $info;
        $media->width = $width;
        $media->height = $height;

        $maxPixels = (int) config('fisiovida.media.thumbnail_max_megapixels', 40) * 1_000_000;
        if ($width * $height > $maxPixels) {
            $this->finish($media, PatientMedia::THUMB_FAILED);

            return;
        }

        @ini_set('memory_limit', '512M');

        $image = match ($info[2]) {
            IMAGETYPE_JPEG => imagecreatefromjpeg($source),
            IMAGETYPE_PNG => imagecreatefrompng($source),
            IMAGETYPE_WEBP => imagecreatefromwebp($source),
            default => false,
        };
        if (! $image) {
            $this->finish($media, PatientMedia::THUMB_FAILED);

            return;
        }

        if ($info[2] === IMAGETYPE_JPEG) {
            $image = $this->applyExifOrientation($image, $source);
        }

        $size = (int) config('fisiovida.media.thumbnail_size', 480);
        $w = imagesx($image);
        $h = imagesy($image);
        $scale = min(1, $size / max($w, $h));
        $thumb = imagescale($image, max(1, (int) round($w * $scale)), max(1, (int) round($h * $scale)));
        imagedestroy($image);

        if (! $thumb) {
            $this->finish($media, PatientMedia::THUMB_FAILED);

            return;
        }

        ob_start();
        imagewebp($thumb, null, 75);
        $bytes = (string) ob_get_clean();
        imagedestroy($thumb);

        $path = dirname($media->path).'/thumbs/'.Str::lower((string) Str::ulid()).'.webp';
        $disk->put($path, $bytes);

        $media->thumbnail_path = $path;
        $this->finish($media, PatientMedia::THUMB_READY);
    }

    /** Las fotos de celular guardan la rotación en EXIF. */
    private function applyExifOrientation(GdImage $image, string $source): GdImage
    {
        if (! function_exists('exif_read_data')) {
            return $image;
        }

        $orientation = (int) (@exif_read_data($source)['Orientation'] ?? 1);
        $angle = match ($orientation) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => 0,
        };

        if ($angle === 0) {
            return $image;
        }

        $rotated = imagerotate($image, $angle, 0);
        if ($rotated) {
            imagedestroy($image);

            return $rotated;
        }

        return $image;
    }

    private function finish(PatientMedia $media, string $status): void
    {
        $media->thumbnail_status = $status;
        $media->saveQuietly();
    }
}
