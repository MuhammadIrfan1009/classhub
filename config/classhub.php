<?php

return [
    'timezone' => env('CLASSHUB_TIMEZONE', 'Asia/Jakarta'),

    'allow_class_creation' => (bool) env('CLASSHUB_ALLOW_CLASS_CREATION', true),

    'max_storage_mb' => (int) env('CLASSHUB_MAX_STORAGE_MB', 500),
];
