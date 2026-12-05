<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum MediaKind: string
{
    use HasOptions;

    case Image = 'image';
    case Video = 'video';

    public function label(): string
    {
        return match ($this) {
            self::Image => 'Foto',
            self::Video => 'Video',
        };
    }

    public static function fromMime(string $mime): self
    {
        return str_starts_with($mime, 'video/') ? self::Video : self::Image;
    }
}
