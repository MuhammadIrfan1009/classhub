<?php

namespace App\Enums;

enum SemesterStatus: string
{
    case Upcoming = 'upcoming';
    case Active = 'active';
    case Archived = 'archived';

    public function label(): string
    {
        return match ($this) {
            self::Upcoming => 'Akan Datang',
            self::Active => 'Aktif',
            self::Archived => 'Diarsipkan',
        };
    }
}
