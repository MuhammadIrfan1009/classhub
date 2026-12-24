<?php

namespace App\Enums;

enum AnnouncementPriority: string
{
    case Normal = 'normal';
    case Important = 'important';
    case Emergency = 'emergency';

    public function label(): string
    {
        return match ($this) {
            self::Normal => 'Biasa',
            self::Important => 'Penting',
            self::Emergency => 'Darurat',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Normal => 'border-slate-300 bg-canvas text-ink dark:border-slate-700 dark:bg-canvas-dark dark:text-ink-dark',
            self::Important => 'border-amber-300 bg-amber-50 text-amber-950 dark:border-amber-700 dark:bg-amber-950/60 dark:text-amber-200',
            self::Emergency => 'border-red-300 bg-red-50 text-red-900 dark:border-red-700 dark:bg-red-950/60 dark:text-red-200',
        };
    }
}
