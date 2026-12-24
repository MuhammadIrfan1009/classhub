<?php

namespace App\Enums;

enum CourseColor: string
{
    case Blue = 'blue';
    case Emerald = 'emerald';
    case Amber = 'amber';
    case Rose = 'rose';
    case Indigo = 'indigo';
    case Teal = 'teal';

    public function label(): string
    {
        return match ($this) {
            self::Blue => 'Biru',
            self::Emerald => 'Hijau',
            self::Amber => 'Kuning',
            self::Rose => 'Merah',
            self::Indigo => 'Nila',
            self::Teal => 'Toska',
        };
    }

    public function dotClass(): string
    {
        return match ($this) {
            self::Blue => 'bg-blue-600 dark:bg-blue-400',
            self::Emerald => 'bg-emerald-600 dark:bg-emerald-400',
            self::Amber => 'bg-amber-600 dark:bg-amber-400',
            self::Rose => 'bg-rose-600 dark:bg-rose-400',
            self::Indigo => 'bg-indigo-600 dark:bg-indigo-400',
            self::Teal => 'bg-teal-600 dark:bg-teal-400',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Blue => 'border-blue-300 bg-blue-50 text-blue-900 dark:border-blue-700 dark:bg-blue-950/60 dark:text-blue-200',
            self::Emerald => 'border-emerald-300 bg-emerald-50 text-emerald-900 dark:border-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-200',
            self::Amber => 'border-amber-300 bg-amber-50 text-amber-900 dark:border-amber-700 dark:bg-amber-950/60 dark:text-amber-200',
            self::Rose => 'border-rose-300 bg-rose-50 text-rose-900 dark:border-rose-700 dark:bg-rose-950/60 dark:text-rose-200',
            self::Indigo => 'border-indigo-300 bg-indigo-50 text-indigo-900 dark:border-indigo-700 dark:bg-indigo-950/60 dark:text-indigo-200',
            self::Teal => 'border-teal-300 bg-teal-50 text-teal-900 dark:border-teal-700 dark:bg-teal-950/60 dark:text-teal-200',
        };
    }
}
