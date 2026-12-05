<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum GuardianRelationship: string
{
    use HasOptions;

    case Madre = 'madre';
    case Padre = 'padre';
    case TutorLegal = 'tutor_legal';
    case Otro = 'otro';

    public function label(): string
    {
        return match ($this) {
            self::Madre => 'Madre',
            self::Padre => 'Padre',
            self::TutorLegal => 'Tutor legal',
            self::Otro => 'Otro',
        };
    }
}
