<?php

namespace App\Services\Notification;

use App\Contracts\NotificationChannelDriver;
use App\Enums\NotificationChannel;
use InvalidArgumentException;

class NotificationChannelManager
{
    public function for(NotificationChannel $channel): NotificationChannelDriver
    {
        return match ($channel) {
            NotificationChannel::Log => app(NotificationChannelDriver::class),
            NotificationChannel::WebPush => app(WebPushNotificationChannel::class),
            default => throw new InvalidArgumentException('Kanal notifikasi tidak didukung.'),
        };
    }
}
