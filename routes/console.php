<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Pengiriman Notifikasi WA Otomatis
Schedule::command('wa:send-progress-mingguan')->weeklyOn(0, '07:00'); // Setiap Minggu pukul 07:00 pagi
Schedule::command('wa:send-progress-semester --semester=1')->cron('0 7 1 1 *'); // 1 Januari pukul 07:00
Schedule::command('wa:send-progress-semester --semester=2')->cron('0 7 1 7 *'); // 1 Juli pukul 07:00

