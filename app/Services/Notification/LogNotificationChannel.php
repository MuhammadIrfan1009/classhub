<?php

namespace App\Services\Notification;

use App\Contracts\NotificationChannelDriver;
use App\Models\Notification;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class LogNotificationChannel implements NotificationChannelDriver
{
    public function send(Notification $notification): string
    {
        $messageId = 'log-'.Str::uuid()->toString();

        Log::info('Classhub notification dispatched', [
            'notification_id' => $notification->getKey(),
            'class_id' => $notification->class_id,
            'user_id' => $notification->user_id,
            'type' => $notification->type->value,
            'source_type' => $notification->source_type,
            'source_id' => $notification->source_id,
            'message_id' => $messageId,
        ]);

        return $messageId;
    }
}
