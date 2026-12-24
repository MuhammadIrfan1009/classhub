<?php

namespace App\Exceptions;

use RuntimeException;

class PushDeliveryFailed extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('Pengiriman Web Push gagal.');
    }
}
