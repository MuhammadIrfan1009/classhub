<?php

namespace App\Enums;

enum EventType: string
{
    case Uts = 'uts';
    case Uas = 'uas';
    case Presentation = 'presentation';
    case Practicum = 'practicum';
    case ClassActivity = 'class';
    case Academic = 'academic';

    public function label(): string
    {
        return match ($this) {
            self::Uts => 'UTS',
            self::Uas => 'UAS',
            self::Presentation => 'Presentasi',
            self::Practicum => 'Praktikum',
            self::ClassActivity => 'Kegiatan Kelas',
            self::Academic => 'Akademik',
        };
    }
}
