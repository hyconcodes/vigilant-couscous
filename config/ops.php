<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Ops dashboard
    |--------------------------------------------------------------------------
    |
    | The superadmin health page. Without OPS_MCP_TOKEN the page still renders
    | the application's own health and explains that server metrics need a
    | token. Nothing here is ever exposed to learners.
    |
    */

    'enabled' => (bool) env('OPS_ENABLED', true),

    'mcp' => [
        'client' => 'namecheap',
        'cache_seconds' => (int) env('OPS_MCP_CACHE_SECONDS', 300),
        'probe_cache_seconds' => (int) env('OPS_MCP_PROBE_CACHE_SECONDS', 300),
        'circuit_seconds' => (int) env('OPS_MCP_CIRCUIT_SECONDS', 60),
        'domain' => env('OPS_DOMAIN', 'praxcamp.com'),
    ],

    'sampling' => [
        'interval_seconds' => 60,
        'retention_days' => 14,
        'chart_buckets' => 48,
    ],

    'thresholds' => [
        'cpu' => 80,
        'memory' => 85,
        'disk' => 90,
        'inodes' => 85,
        'ssl_days' => 14,
        'scheduler_minutes' => 5,
        'ttfb_ms' => 1200,
        'failed_jobs' => 1,
    ],

    'logs' => [
        'lines' => 200,
        'kinds' => [
            'error' => 'PHP error log',
            'home_error' => 'Account error log',
            'access' => 'Access log',
        ],
    ],

];
