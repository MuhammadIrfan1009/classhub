<?php

namespace App\Exceptions;

use RuntimeException;

class NoPushSubscriptions extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('Penerima tidak memiliki langganan push aktif.');
    }
}
