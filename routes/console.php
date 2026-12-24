<?php

use App\Services\Notification\ReminderEngine;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('classhub:process-reminders', function (ReminderEngine $engine) {
    $engine->runScheduler();
    $this->info('Pengingat kelas telah diproses.');
})->purpose('Memproses pengingat dan notifikasi terjadwal CLASSHUB');

Schedule::command('classhub:process-reminders')
    ->everyMinute()
    ->withoutOverlapping();
