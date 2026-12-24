<?php

namespace App\Enums;

enum AttachmentType: string
{
    case File = 'file';
    case Link = 'link';

    public function label(): string
    {
        return match ($this) {
            self::File => 'Berkas',
            self::Link => 'Tautan',
        };
    }
}
