<?php

return [
    'timezone' => env('CLASSHUB_TIMEZONE', 'Asia/Jakarta'),

    'allow_class_creation' => (bool) env('CLASSHUB_ALLOW_CLASS_CREATION', true),

    'max_storage_mb' => (int) env('CLASSHUB_MAX_STORAGE_MB', 500),

    'default_reminder_offsets' => [4320, 1440, 180],

    'reminder_stale_minutes' => (int) env('CLASSHUB_REMINDER_STALE_MINUTES', 60),

    'notification_stale_hours' => (int) env('CLASSHUB_NOTIFICATION_STALE_HOURS', 24),

    'notification_sending_timeout_minutes' => (int) env('CLASSHUB_NOTIFICATION_SENDING_TIMEOUT_MINUTES', 15),

    'notification_channel' => env('CLASSHUB_NOTIFICATION_CHANNEL', 'log'),

    'web_push' => [
        'subject' => env('WEB_PUSH_VAPID_SUBJECT'),
        'public_key' => env('WEB_PUSH_VAPID_PUBLIC_KEY'),
        'private_key' => env('WEB_PUSH_VAPID_PRIVATE_KEY'),
    ],
];
