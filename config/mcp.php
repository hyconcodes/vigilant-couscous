<?php

use App\Support\Ops\OpsClient;

return [

    /*
    |--------------------------------------------------------------------------
    | MCP Clients
    |--------------------------------------------------------------------------
    |
    | The ops dashboard reads server metrics from the cPanel control plane over
    | MCP. Only the tools listed in OpsClient::ALLOWED_TOOLS are reachable: the
    | client refuses anything else before a request is ever made.
    |
    */

    'clients' => [
        'namecheap' => [
            'url' => env('OPS_MCP_URL', 'https://premium242.web-hosting.com/mcp'),
            'token' => env('OPS_MCP_TOKEN'),
            'timeout' => (float) env('OPS_MCP_TIMEOUT', 30),
            'tools' => [
                'only' => OpsClient::ALLOWED_TOOLS,
            ],
        ],
    ],

];
