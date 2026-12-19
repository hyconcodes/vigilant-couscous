<?php

namespace App\Jobs;

use App\Support\Ops\MetricSampler;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/**
 * Records one server metric sample from the scheduler.
 */
class SampleServerMetrics implements ShouldQueue
{
    use Queueable;

    public function handle(MetricSampler $sampler): void
    {
        $sampler->sample();
    }

    public function failed(Throwable $exception): void
    {
        report($exception);
    }
}
