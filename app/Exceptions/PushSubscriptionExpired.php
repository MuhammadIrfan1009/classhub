<?php

namespace App\Exceptions;

use RuntimeException;

class PushSubscriptionExpired extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('Langganan push perangkat sudah tidak aktif.');
    }
}
