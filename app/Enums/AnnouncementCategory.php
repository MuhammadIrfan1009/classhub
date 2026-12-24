<?php

namespace App\Enums;

enum AnnouncementCategory: string
{
    case General = 'general';
    case Course = 'course';
    case Academic = 'academic';
    case ScheduleChange = 'schedule_change';
    case Important = 'important';
    case Emergency = 'emergency';

    public function label(): string
    {
        return match ($this) {
            self::General => 'Umum',
            self::Course => 'Mata Kuliah',
            self::Academic => 'Akademik',
            self::ScheduleChange => 'Perubahan Jadwal',
            self::Important => 'Penting',
            self::Emergency => 'Darurat',
        };
    }

    public function allowedForPj(): bool
    {
        return ! in_array($this, [self::General, self::Emergency], true);
    }
}
