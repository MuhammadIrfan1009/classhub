<?php

namespace App\Exceptions;

use RuntimeException;

class MissingVapidConfiguration extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('Konfigurasi VAPID belum lengkap.');
    }
}
