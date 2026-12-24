<?php

namespace App\Enums;

enum ReminderSubject: string
{
    case Task = 'task';
    case Event = 'event';

    public function label(): string
    {
        return match ($this) {
            self::Task => 'Tugas',
            self::Event => 'Acara',
        };
    }
}
