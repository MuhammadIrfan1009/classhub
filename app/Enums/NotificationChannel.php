<?php

namespace App\Enums;

enum NotificationChannel: string
{
    case Log = 'log';
    case WebPush = 'webpush';
}
