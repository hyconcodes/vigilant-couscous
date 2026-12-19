<?php

use App\Jobs\SampleServerMetrics;
use App\Models\ServerMetricSample;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
|--------------------------------------------------------------------------
| Ops dashboard
|--------------------------------------------------------------------------
|
| The heartbeat proves the scheduler is alive; the sample job builds the chart
| history; the daily prune keeps the table bounded.
|
*/

Schedule::call(function (): void {
    Cache::put('ops:scheduler:heartbeat', now()->toIso8601String(), 3600);
})->everyMinute()->name('ops-heartbeat');

Schedule::job(new SampleServerMetrics)
    ->everyMinute()
    ->withoutOverlapping()
    ->name('ops-sample');

Schedule::call(function (): void {
    ServerMetricSample::prune();
})->daily()->name('ops-prune');
