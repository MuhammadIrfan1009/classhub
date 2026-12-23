<?php

namespace App\Enums;

enum MemberStatus: string
{
    case Pending = 'pending';
    case Active = 'active';
    case Removed = 'removed';
    case Left = 'left';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu Persetujuan',
            self::Active => 'Aktif',
            self::Removed => 'Dikeluarkan',
            self::Left => 'Keluar',
        };
    }
}
