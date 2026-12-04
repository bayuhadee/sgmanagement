<?php

use Illuminate\Support\Facades\Schedule;

// Sinkron Google Review tiap hari jam 06.00 WITA (timezone aplikasi: Asia/Makassar).
// Di cPanel cukup satu cron: * * * * * php /home/USER/sgmanagement/artisan schedule:run
Schedule::command('reviews:sync')->dailyAt('06:00')->withoutOverlapping();
