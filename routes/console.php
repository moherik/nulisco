<?php

use App\Jobs\UpdateHotScores;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::job(new UpdateHotScores)
    ->everyFiveMinutes()
    ->withoutOverlapping();

Schedule::command('posts:recount')
    ->dailyAt('03:00')
    ->withoutOverlapping();

Schedule::command('media:cleanup')
    ->dailyAt('03:30')
    ->withoutOverlapping();
