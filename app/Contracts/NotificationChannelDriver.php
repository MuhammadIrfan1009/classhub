<?php

namespace App\Contracts;

use App\Models\Notification;

interface NotificationChannelDriver
{
    /**
     * Send the notification and return provider message ID.
     */
    public function send(Notification $notification): string;
}
