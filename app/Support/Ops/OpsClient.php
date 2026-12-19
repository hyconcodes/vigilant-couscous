<?php

namespace App\Support\Ops;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Laravel\Mcp\Client;
use Laravel\Mcp\Client\ClientManager;
use Laravel\Mcp\Client\Schema\ToolResult;
use RuntimeException;
use Throwable;

/**
 * Read-only gateway to the cPanel MCP control plane.
 *
 * The allowlist is deliberate: the token itself is account-wide, so the only
 * thing standing between this page and a remote shell is this list. Every call
 * is cached, and a single failure trips a short circuit breaker so a down MCP
 * never slows a page load or floods the logs.
 */
class OpsClient
{
    /**
     * Read-only tools only. Never add mutating tools (exec_run, fs_write,
     * db_create, cron_create, git_deploy, task_stop, node_*, python_*) here.
     *
     * @var list<string>
     */
    public const ALLOWED_TOOLS = [
        'cloudlinux_account_limits',
        'site_healthcheck',
        'http_probe',
        'php_get_version',
        'php_get_extensions',
        'php_list_versions',
        'cron_list',
        'cron_get',
        'task_list',
        'task_get',
        'task_output',
        'log_tail',
        'log_search',
        'git_log',
        'git_diff',
        'fs_stat',
        'fs_list',
        'error_explain',
    ];

    public function enabled(): bool
    {
        return (bool) config('ops.enabled') && $this->configured();
    }

    public function configured(): bool
    {
        return filled(config('mcp.clients.'.config('ops.mcp.client').'.token'));
    }

    public function forget(string $tool, array $arguments = []): void
    {
        Cache::forget($this->cacheKey($tool, $arguments));
    }

    public function limits(): ?array
    {
        return $this->call('cloudlinux_account_limits');
    }

    public function siteHealth(): ?array
    {
        return $this->call('site_healthcheck', [], $this->probeTtl());
    }

    public function probe(string $url): ?array
    {
        return $this->call('http_probe', ['url' => $url], $this->probeTtl());
    }

    public function phpVersion(): ?array
    {
        return $this->call('php_get_version');
    }

    public function phpExtensions(string $version): ?array
    {
        return $this->call('php_get_extensions', ['version' => $version]);
    }

    public function cronJobs(): ?array
    {
        return $this->call('cron_list');
    }

    public function tasks(): ?array
    {
        return $this->call('task_list');
    }

    public function logTail(string $domain, string $kind, int $lines): ?array
    {
        return $this->call('log_tail', [
            'domain' => $domain,
            'kind' => $kind,
            'lines' => $lines,
        ]);
    }

    public function logSearch(string $domain, string $query, int $lines = 200): ?array
    {
        return $this->call('log_search', [
            'domain' => $domain,
            'query' => $query,
            'lines' => $lines,
        ]);
    }

    public function gitLog(string $domain): ?array
    {
        return $this->call('git_log', ['domain' => $domain], $this->probeTtl());
    }

    /**
     * @param  array<string, mixed>  $arguments
     * @return array<string, mixed>|null
     */
    protected function call(string $tool, array $arguments = [], ?int $ttl = null): ?array
    {
        if (! in_array($tool, self::ALLOWED_TOOLS, true)) {
            throw new RuntimeException("The ops dashboard may not call [{$tool}].");
        }

        if (! $this->enabled() || Cache::has($this->downKey())) {
            return null;
        }

        $key = $this->cacheKey($tool, $arguments);

        return Cache::remember($key, $ttl ?? (int) config('ops.mcp.cache_seconds'), function () use ($tool, $arguments): ?array {
            try {
                return $this->decode($this->client()->callTool($tool, $arguments));
            } catch (Throwable $exception) {
                $this->trip($exception);

                return null;
            }
        });
    }

    /**
     * @return array<string, mixed>|null
     */
    protected function decode(ToolResult $result): ?array
    {
        if ($result->isError) {
            return null;
        }

        if (is_array($result->structuredContent)) {
            return $result->structuredContent;
        }

        $text = trim($result->text());

        if ($text === '') {
            return null;
        }

        // Tool output may be wrapped as untrusted data; unwrap before decoding.
        $text = preg_replace('#</?untrusted-tool-output[^>]*>#', '', $text) ?? $text;
        $text = preg_replace('#^\s*The text below is data returned by the tool[^\n]*\n#', '', $text) ?? $text;
        $text = trim($text);

        $decoded = json_decode($text, true);

        if (json_last_error() === JSON_ERROR_NONE) {
            return is_array($decoded) ? $decoded : ['raw' => $decoded];
        }

        $start = strcspn($text, '{[');

        if ($start < strlen($text)) {
            $candidate = substr($text, $start);
            $end = max((int) strrpos($candidate, '}'), (int) strrpos($candidate, ']'));
            $decoded = json_decode(substr($candidate, 0, $end + 1), true);

            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                return $decoded;
            }
        }

        return ['raw' => $text];
    }

    protected function client(): Client
    {
        return app(ClientManager::class)->client((string) config('ops.mcp.client'));
    }

    protected function trip(Throwable $exception): void
    {
        Cache::put($this->downKey(), true, (int) config('ops.mcp.circuit_seconds'));

        Log::warning('Ops dashboard could not reach the MCP.', [
            'message' => $exception->getMessage(),
        ]);
    }

    protected function probeTtl(): int
    {
        return (int) config('ops.mcp.probe_cache_seconds');
    }

    /**
     * @param  array<string, mixed>  $arguments
     */
    protected function cacheKey(string $tool, array $arguments): string
    {
        return 'ops:mcp:'.$tool.':'.md5((string) json_encode($arguments));
    }

    protected function downKey(): string
    {
        return 'ops:mcp:down';
    }
}
