<?php

use App\Actions\Payments\ExpirePendingOrders;
use App\Actions\Payments\ReleaseWalletEarnings;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::call(fn () => app(ReleaseWalletEarnings::class)->handle())
    ->hourly()
    ->name('release-wallet-earnings')
    ->withoutOverlapping();

Schedule::call(fn () => app(ExpirePendingOrders::class)->handle())
    ->everyTenMinutes()
    ->name('expire-pending-orders')
    ->withoutOverlapping();
