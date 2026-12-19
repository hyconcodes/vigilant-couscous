<?php

namespace App\Support\Ops;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Health of the application itself, independent of the MCP.
 *
 * Everything here is a cheap native probe so the dashboard still works when
 * the control plane is unreachable or no token has been configured.
 */
class NativeProbe
{
    /**
     * @return array<string, mixed>
     */
    public function snapshot(): array
    {
        return [
            'app' => $this->app(),
            'database' => $this->database(),
            'cache' => $this->cache(),
            'queue' => $this->queue(),
            'scheduler' => $this->scheduler(),
            'storage' => $this->storage(),
            'r2' => $this->r2(),
            'mail' => $this->mail(),
            'host' => $this->host(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function app(): array
    {
        return [
            'environment' => app()->environment(),
            'debug' => (bool) config('app.debug'),
            'url' => (string) config('app.url'),
            'php' => PHP_VERSION,
            'laravel' => app()->version(),
            'timezone' => (string) config('app.timezone'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function database(): array
    {
        $start = microtime(true);

        try {
            DB::select('select 1');

            return [
                'connected' => true,
                'latency_ms' => round((microtime(true) - $start) * 1000, 1),
                'driver' => (string) config('database.default'),
                'database' => (string) config('database.connections.'.config('database.default').'.database'),
            ];
        } catch (Throwable $exception) {
            return [
                'connected' => false,
                'latency_ms' => null,
                'driver' => (string) config('database.default'),
                'database' => null,
                'error' => $exception->getMessage(),
            ];
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function cache(): array
    {
        $key = 'ops:health:'.now()->timestamp;
        $start = microtime(true);

        try {
            Cache::put($key, 'ok', 10);
            $ok = Cache::get($key) === 'ok';
            Cache::forget($key);

            return [
                'healthy' => $ok,
                'latency_ms' => round((microtime(true) - $start) * 1000, 1),
                'store' => (string) config('cache.default'),
            ];
        } catch (Throwable $exception) {
            return [
                'healthy' => false,
                'latency_ms' => null,
                'store' => (string) config('cache.default'),
                'error' => $exception->getMessage(),
            ];
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function queue(): array
    {
        $driver = (string) config('queue.default');
        $pending = null;
        $oldestMinutes = null;
        $failed = null;
        $lastFailedAt = null;

        try {
            if (Schema::hasTable('jobs')) {
                $pending = DB::table('jobs')->count();
                $oldest = DB::table('jobs')->min('available_at');

                if ($oldest !== null) {
                    $oldestMinutes = max(0, (int) floor((now()->timestamp - (int) $oldest) / 60));
                }
            }

            if (Schema::hasTable('failed_jobs')) {
                $failed = DB::table('failed_jobs')->count();
                $lastFailed = DB::table('failed_jobs')->max('failed_at');
                $lastFailedAt = $lastFailed ? (string) $lastFailed : null;
            }
        } catch (Throwable) {
            // A missing queue table simply means the driver is not database.
        }

        return [
            'driver' => $driver,
            'pending' => $pending,
            'oldest_minutes' => $oldestMinutes,
            'failed' => $failed,
            'last_failed_at' => $lastFailedAt,
            'running' => $oldestMinutes !== null && $oldestMinutes <= 5,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function scheduler(): array
    {
        $heartbeat = Cache::get('ops:scheduler:heartbeat');

        if (! is_string($heartbeat) || $heartbeat === '') {
            return ['last_run' => null, 'minutes_ago' => null, 'running' => false];
        }

        try {
            $at = Carbon::parse($heartbeat);
        } catch (Throwable) {
            return ['last_run' => null, 'minutes_ago' => null, 'running' => false];
        }

        $minutes = max(0, (int) floor($at->diffInMinutes(now(), true)));

        return [
            'last_run' => $at->toIso8601String(),
            'minutes_ago' => $minutes,
            'running' => $minutes <= (int) config('ops.thresholds.scheduler_minutes'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function storage(): array
    {
        $path = storage_path();
        $free = @disk_free_space($path);
        $total = @disk_total_space($path);

        return [
            'writable' => is_writable($path),
            'free_mb' => $free === false ? null : (int) round($free / 1048576),
            'total_mb' => $total === false ? null : (int) round($total / 1048576),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function r2(): array
    {
        $configured = filled(config('filesystems.disks.r2.key'))
            && filled(config('filesystems.disks.r2.bucket'));

        if (! $configured) {
            return ['configured' => false, 'reachable' => null];
        }

        $reachable = Cache::remember('ops:r2:reachable', 300, function (): ?bool {
            try {
                Storage::disk('r2')->exists('.ops-heartbeat');

                return true;
            } catch (Throwable) {
                return false;
            }
        });

        return ['configured' => true, 'reachable' => $reachable];
    }

    /**
     * @return array<string, mixed>
     */
    private function mail(): array
    {
        return [
            'mailer' => (string) config('mail.default'),
            'from' => (string) config('mail.from.address'),
            'queued_only' => config('mail.default') === 'log',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function host(): array
    {
        $load = function_exists('sys_getloadavg') ? @sys_getloadavg() : null;

        return [
            'load_1m' => is_array($load) ? round((float) $load[0], 2) : null,
            'memory_usage_mb' => (int) round(memory_get_usage(true) / 1048576),
            'memory_limit' => (string) ini_get('memory_limit'),
            'php_sapi' => PHP_SAPI,
        ];
    }
}
