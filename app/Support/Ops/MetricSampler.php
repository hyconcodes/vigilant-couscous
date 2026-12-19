<?php

namespace App\Support\Ops;

use App\Models\ServerMetricSample;
use Illuminate\Support\Facades\Cache;

/**
 * Turns one MCP limits reading into a stored metric sample.
 *
 * Shared by the scheduler job and the ops page so history still builds when
 * the scheduler is not configured yet.
 */
class MetricSampler
{
    public function __construct(private readonly OpsClient $client) {}

    public function sample(bool $force = false): bool
    {
        if (! $this->client->enabled()) {
            return false;
        }

        if (! $force && $this->recentSampleExists()) {
            return false;
        }

        $limits = $this->client->limits();

        if (! is_array($limits)) {
            return false;
        }

        $site = $this->client->siteHealth();

        Cache::put('ops:server:snapshot', [
            'limits' => $limits,
            'site' => $site,
            'cron' => $this->client->cronJobs(),
            'captured_at' => now()->toIso8601String(),
        ], 3600);

        return $this->record($limits, $site, $force);
    }

    /**
     * Store a sample from data the caller already fetched, so the page never
     * pays for a second pair of MCP calls just to fill the chart.
     *
     * @param  array<string, mixed>  $limits
     * @param  array<string, mixed>|null  $site
     */
    public function record(array $limits, ?array $site, bool $force = false): bool
    {
        if (! $force && $this->recentSampleExists()) {
            return false;
        }

        $domain = (string) config('ops.mcp.domain');

        ServerMetricSample::query()->create([
            'captured_at' => now(),
            'source' => 'mcp',
            'cpu_percent' => $this->decimal($limits['cpu_used_percent'] ?? null),
            'mem_used_mb' => $this->toMegabytes($limits['phys_mem_used_bytes'] ?? null),
            'mem_limit_mb' => $this->toMegabytes($limits['phys_mem_limit_bytes'] ?? null),
            'io_kbps' => $this->number($limits['io_used_kbps'] ?? null),
            'iops' => $this->number($limits['iops_used'] ?? null),
            'processes' => $this->number($limits['num_proc_used'] ?? null),
            'entry_processes' => $this->number($limits['entry_process_used'] ?? null),
            'disk_used_mb' => $this->number($limits['disk_used_mb'] ?? null),
            'inodes_used' => $this->number($limits['inodes_used'] ?? null),
            'ttfb_ms' => $this->domainMetric($site, $domain, 'ttfb_ms'),
            'ssl_days_left' => $this->domainMetric($site, $domain, 'ssl_days_left'),
        ]);

        return true;
    }

    private function recentSampleExists(): bool
    {
        $last = ServerMetricSample::query()->latest('captured_at')->value('captured_at');

        return $last !== null
            && now()->diffInSeconds($last, true) < (int) config('ops.sampling.interval_seconds');
    }

    private function number(mixed $value): ?int
    {
        if (! is_numeric($value)) {
            return null;
        }

        return (int) round((float) $value);
    }

    private function decimal(mixed $value): ?float
    {
        if (! is_numeric($value)) {
            return null;
        }

        return round((float) $value, 2);
    }

    private function toMegabytes(mixed $bytes): ?int
    {
        if (! is_numeric($bytes)) {
            return null;
        }

        return (int) round(((float) $bytes) / 1048576);
    }

    /**
     * @param  array<string, mixed>|null  $site
     */
    private function domainMetric(?array $site, string $domain, string $key): ?int
    {
        $domains = $site['domains'] ?? [];

        if (! is_array($domains)) {
            return null;
        }

        foreach ($domains as $entry) {
            if (! is_array($entry) || ($entry['domain'] ?? null) !== $domain) {
                continue;
            }

            return $this->number($entry[$key] ?? null);
        }

        return null;
    }
}
