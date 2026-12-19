<?php

use App\Models\ServerMetricSample;
use App\Support\Ops\ChartSeries;
use App\Support\Ops\MetricSampler;
use App\Support\Ops\OpsClient;
use Illuminate\Support\Carbon;

beforeEach(function () {
    config(['ops.mcp.domain' => 'praxcamp.test']);
});

function limitsOnlyClient(): OpsClient
{
    return new class extends OpsClient
    {
        public function configured(): bool
        {
            return true;
        }

        public function limits(): ?array
        {
            return [
                'cpu_used_percent' => 12.5,
                'phys_mem_used_bytes' => 256 * 1048576,
                'phys_mem_limit_bytes' => 2048 * 1048576,
                'io_used_kbps' => 40,
                'num_proc_used' => 7,
                'disk_used_mb' => 100,
                'inodes_used' => 50,
            ];
        }

        public function siteHealth(): ?array
        {
            return ['domains' => [[
                'domain' => 'praxcamp.test',
                'ssl_days_left' => 90,
            ]]];
        }
    };
}

it('stores a metric sample from the control plane', function () {
    app()->instance(OpsClient::class, limitsOnlyClient());

    app(MetricSampler::class)->sample(force: true);

    $sample = ServerMetricSample::query()->sole();

    expect($sample->cpu_percent)->toBe(12.5)
        ->and($sample->mem_used_mb)->toBe(256)
        ->and($sample->mem_limit_mb)->toBe(2048)
        ->and($sample->processes)->toBe(7)
        ->and($sample->ssl_days_left)->toBe(90);
});

it('skips a sample when one was just recorded', function () {
    app()->instance(OpsClient::class, limitsOnlyClient());

    ServerMetricSample::factory()->create(['captured_at' => now()]);

    app(MetricSampler::class)->sample();

    expect(ServerMetricSample::query()->count())->toBe(1);
});

it('prunes samples older than the retention window', function () {
    ServerMetricSample::factory()->create(['captured_at' => now()->subDays(30)]);
    ServerMetricSample::factory()->create(['captured_at' => now()->subDay()]);

    expect(ServerMetricSample::prune())->toBe(1)
        ->and(ServerMetricSample::query()->count())->toBe(1);
});

it('buckets samples into evenly spaced averages', function () {
    $from = Carbon::parse('2026-01-01 00:00:00');
    $to = $from->copy()->addMinutes(4);

    foreach ([1, 1, 3, 5] as $index => $value) {
        ServerMetricSample::factory()->create([
            'captured_at' => $from->copy()->addMinutes($index),
            'cpu_percent' => $value,
        ]);
    }

    $series = ChartSeries::buckets(
        ServerMetricSample::query()->orderBy('captured_at')->get(),
        'cpu_percent',
        $from,
        $to,
        2,
    );

    expect($series)->toHaveCount(2)
        ->and($series[0]['value'])->toBe(1.0)
        ->and($series[1]['value'])->toBe(4.0)
        ->and(ChartSeries::peak($series))->toBe(4.0);
});
