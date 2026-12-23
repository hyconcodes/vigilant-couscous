<?php

use App\Models\ServerMetricSample;
use App\Support\Ops\ChartSeries;
use App\Support\Ops\MetricSampler;
use App\Support\Ops\NativeProbe;
use App\Support\Ops\OpsClient;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    public bool $configured = false;

    public bool $online = false;

    public bool $serverLoading = false;

    public bool $serverLoaded = false;

    public ?string $serverCapturedAt = null;

    public ?string $serverError = null;

    public string $range = '24h';

    public string $logKind = 'error';

    public bool $logsRequested = false;

    public ?string $lastUpdated = null;

    /** @var list<array{tone: string, text: string}> */
    public array $alerts = [];

    /** @var array<string, mixed> */
    public array $limits = [];

    /** @var array<string, mixed> */
    public array $site = [];

    /** @var list<array<string, mixed>> */
    public array $cronRows = [];

    /** @var array{available: bool, text: string} */
    public array $logs = ['available' => false, 'text' => ''];

    /** @var array<string, array{points: list<float|null>, peak: float|null, max: float|null, unit: string}> */
    public array $charts = [];

    /** @var array<string, mixed> */
    public array $native = [];

    /** @var list<array{name: string, mb: float, rows: int}> */
    public array $dbTables = [];

    public function mount(): void
    {
        Gate::authorize('access-admin');

        $this->configured = app(OpsClient::class)->configured();

        $this->applySnapshot();
        $this->load();
    }

    /**
     * Server data comes from the sampler's cached snapshot, so the page never
     * waits on a multi-second control-plane call.
     */
    private function applySnapshot(): void
    {
        $snapshot = Cache::get('ops:server:snapshot');

        if (! is_array($snapshot)) {
            $this->serverLoaded = false;
            $this->online = false;

            return;
        }

        $this->limits = is_array($snapshot['limits'] ?? null) ? $snapshot['limits'] : [];
        $this->site = is_array($snapshot['site'] ?? null) ? $snapshot['site'] : [];
        $this->cronRows = $this->mapCron(is_array($snapshot['cron'] ?? null) ? $snapshot['cron'] : []);

        $this->serverLoaded = true;
        $this->online = $this->limits !== [] || $this->site !== [];
        $this->serverCapturedAt = is_string($snapshot['captured_at'] ?? null) ? $snapshot['captured_at'] : null;
    }

    /**
     * Native health is instant. Server metrics arrive separately because each
     * control-plane call takes several seconds.
     */
    public function load(): void
    {
        $this->native = app(NativeProbe::class)->snapshot();
        $this->dbTables = $this->tableSizes();

        $this->buildCharts();
        $this->buildAlerts();

        $this->lastUpdated = now()->toIso8601String();
    }

    /**
     * Runs after the first paint (wire:init) so the page is never blank.
     */
    public function loadServer(): void
    {
        if (! $this->configured) {
            $this->serverLoading = false;

            return;
        }

        $this->serverLoading = true;
        $this->serverError = null;

        $sampler = app(MetricSampler::class);

        if ($sampler->sample(force: true)) {
            $this->applySnapshot();
        }

        if (! $this->serverLoaded) {
            $this->serverError = 'The control plane did not answer. Server metrics are unavailable right now.';
        }

        $this->serverLoading = false;

        $this->load();
    }

    public function refresh(): void
    {
        $this->load();
    }

    public function refreshServer(): void
    {
        $ops = app(OpsClient::class);

        $ops->forget('cloudlinux_account_limits');
        $ops->forget('site_healthcheck');
        $ops->forget('cron_list');

        $this->loadServer();
    }

    public function updatedRange(): void
    {
        $this->buildCharts();
    }

    public function updatedLogKind(): void
    {
        if ($this->logsRequested) {
            $this->loadLogs();
        }
    }

    public function loadLogs(): void
    {
        $this->logsRequested = true;

        $result = app(OpsClient::class)->logTail(
            $this->domain,
            $this->logKind,
            (int) config('ops.logs.lines'),
        );

        $this->logs = [
            'available' => $result !== null,
            'text' => $this->flatten($result),
        ];
    }

    #[Computed]
    public function domain(): string
    {
        return (string) config('ops.mcp.domain');
    }

    /**
     * @return list<array{label: string, value: string|null, unit: string, sub: string|null, percent: float|null, tone: string}>
     */
    #[Computed]
    public function tiles(): array
    {
        $cpu = $this->num($this->limits['cpu_used_percent'] ?? null);
        $cpuLimit = $this->num($this->limits['cpu_limit_percent'] ?? null);

        $memUsed = $this->megabytes($this->limits['phys_mem_used_bytes'] ?? null);
        $memLimit = $this->megabytes($this->limits['phys_mem_limit_bytes'] ?? null);

        $diskUsed = $this->num($this->limits['disk_used_mb'] ?? null);
        $diskLimit = $this->num($this->limits['disk_limit_mb'] ?? null);

        $inodesUsed = $this->num($this->limits['inodes_used'] ?? null);
        $inodeLimit = $this->num($this->limits['inode_limit'] ?? null);

        $processes = $this->num($this->limits['num_proc_used'] ?? null);
        $processLimit = $this->num($this->limits['num_proc_limit'] ?? null);

        return [
            [
                'label' => 'CPU',
                'value' => $cpu === null ? null : (string) round($cpu),
                'unit' => '%',
                'sub' => $cpuLimit ? 'of '.$cpuLimit.'% allowance' : null,
                'percent' => $cpu === null ? null : min(100, $cpu),
                'tone' => $this->toneFor($cpu, (int) config('ops.thresholds.cpu')),
            ],
            [
                'label' => 'Memory',
                'value' => $memUsed === null ? null : (string) $memUsed,
                'unit' => ' MB',
                'sub' => $memLimit ? 'of '.$memLimit.' MB' : null,
                'percent' => $this->percent($memUsed, $memLimit),
                'tone' => $this->toneFor($this->percent($memUsed, $memLimit), (int) config('ops.thresholds.memory')),
            ],
            [
                'label' => 'Disk',
                'value' => $diskUsed === null ? null : (string) $diskUsed,
                'unit' => ' MB',
                'sub' => $diskLimit ? 'of '.$diskLimit.' MB' : 'Unlimited quota',
                'percent' => $diskLimit ? $this->percent($diskUsed, $diskLimit) : null,
                'tone' => $this->toneFor($diskLimit ? $this->percent($diskUsed, $diskLimit) : null, (int) config('ops.thresholds.disk')),
            ],
            [
                'label' => 'Inodes',
                'value' => $inodesUsed === null ? null : number_format($inodesUsed),
                'unit' => '',
                'sub' => $inodeLimit ? 'of '.number_format($inodeLimit) : null,
                'percent' => $this->percent($inodesUsed, $inodeLimit),
                'tone' => $this->toneFor($this->percent($inodesUsed, $inodeLimit), (int) config('ops.thresholds.inodes')),
            ],
            [
                'label' => 'Processes',
                'value' => $processes === null ? null : (string) $processes,
                'unit' => '',
                'sub' => $processLimit ? 'of '.$processLimit : null,
                'percent' => $this->percent($processes, $processLimit),
                'tone' => 'brand',
            ],
            [
                'label' => 'Site',
                'value' => $this->siteStatus() === null ? null : (string) $this->siteStatus(),
                'unit' => '',
                'sub' => $this->domain(),
                'percent' => null,
                'tone' => $this->siteStatus() === 200 ? 'success' : 'danger',
            ],
        ];
    }

    private function buildCharts(): void
    {
        $days = $this->range === '7d' ? 7 : 1;
        $buckets = $this->range === '7d' ? 84 : 48;
        $from = now()->subDays($days);
        $to = now();

        try {
            $samples = ServerMetricSample::query()
                ->where('captured_at', '>=', $from)
                ->orderBy('captured_at')
                ->get();
        } catch (\Throwable) {
            $samples = collect();
        }

        $cpu = ChartSeries::buckets($samples, 'cpu_percent', $from, $to, $buckets);
        $memory = ChartSeries::buckets($samples, 'mem_used_mb', $from, $to, $buckets);
        $io = ChartSeries::buckets($samples, 'io_kbps', $from, $to, $buckets);

        $this->charts = [
            'cpu' => [
                'points' => ChartSeries::values($cpu),
                'peak' => ChartSeries::peak($cpu),
                'max' => 100,
                'unit' => '%',
            ],
            'memory' => [
                'points' => ChartSeries::values($memory),
                'peak' => ChartSeries::peak($memory),
                'max' => (float) ($this->megabytes($this->limits['phys_mem_limit_bytes'] ?? null) ?? 0) ?: null,
                'unit' => ' MB',
            ],
            'io' => [
                'points' => ChartSeries::values($io),
                'peak' => ChartSeries::peak($io),
                'max' => null,
                'unit' => ' KB/s',
            ],
        ];
    }

    private function buildAlerts(): void
    {
        $alerts = [];
        $thresholds = config('ops.thresholds');

        if (data_get($this->native, 'app.debug') === true) {
            $alerts[] = ['tone' => 'danger', 'text' => 'APP_DEBUG is on. Stack traces can be shown to visitors.'];
        }

        if ($this->configured && $this->serverError !== null) {
            $alerts[] = ['tone' => 'amber', 'text' => $this->serverError];
        }

        if (($this->native['scheduler']['running'] ?? false) === false) {
            $alerts[] = ['tone' => 'amber', 'text' => 'The scheduler has not run recently. Pass reminders and sampling will not run.'];
        }

        if (($this->native['queue']['failed'] ?? 0) >= (int) $thresholds['failed_jobs']) {
            $alerts[] = ['tone' => 'danger', 'text' => $this->native['queue']['failed'].' failed jobs need attention.'];
        }

        if (($this->native['mail']['queued_only'] ?? false) === true) {
            $alerts[] = ['tone' => 'amber', 'text' => 'Mail is set to the log driver. Verification codes are not being delivered.'];
        }

        $diskPercent = $this->percent(
            $this->num($this->limits['disk_used_mb'] ?? null),
            $this->num($this->limits['disk_limit_mb'] ?? null) ?: null,
        );

        if ($diskPercent !== null && $diskPercent >= (int) $thresholds['disk']) {
            $alerts[] = ['tone' => 'danger', 'text' => 'Disk usage is at '.round($diskPercent).'%.'];
        }

        $inodePercent = $this->percent(
            $this->num($this->limits['inodes_used'] ?? null),
            $this->num($this->limits['inode_limit'] ?? null) ?: null,
        );

        if ($inodePercent !== null && $inodePercent >= (int) $thresholds['inodes']) {
            $alerts[] = ['tone' => 'danger', 'text' => 'Inode usage is at '.round($inodePercent).'%.'];
        }

        $ssl = $this->sslDays();
        if ($ssl !== null && $ssl <= (int) $thresholds['ssl_days']) {
            $alerts[] = [
                'tone' => $ssl <= 7 ? 'danger' : 'amber',
                'text' => 'TLS certificate expires in '.$ssl.' days.',
            ];
        }

        $this->alerts = $alerts;
    }

    public function sslDays(): ?int
    {
        $domains = $this->site['domains'] ?? [];
        $domain = $this->domain();

        if (is_array($domains)) {
            foreach ($domains as $entry) {
                if (is_array($entry) && ($entry['domain'] ?? null) === $domain) {
                    return $this->num($entry['ssl_days_left'] ?? null);
                }
            }
        }

        return $this->num($this->site['ssl_days_left'] ?? null);
    }

    public function siteStatus(): ?int
    {
        $domains = $this->site['domains'] ?? [];

        if (is_array($domains)) {
            foreach ($domains as $entry) {
                if (is_array($entry) && ($entry['domain'] ?? null) === $this->domain()) {
                    return $this->num($entry['status_code'] ?? null);
                }
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return list<array{schedule: string, command: string, enabled: bool, last: string|null}>
     */
    private function mapCron(array $payload): array
    {
        $jobs = $payload['jobs'] ?? $payload['crons'] ?? [];

        if (! is_array($jobs)) {
            return [];
        }

        return collect($jobs)
            ->filter(fn ($job): bool => is_array($job))
            ->map(fn (array $job): array => [
                'schedule' => (string) ($job['schedule'] ?? '—'),
                'command' => trim((string) ($job['executable'] ?? '').' '.implode(' ', (array) ($job['args'] ?? []))),
                'enabled' => (bool) ($job['enabled'] ?? true),
                'last' => isset($job['last_run_at']) ? (string) $job['last_run_at'] : null,
            ])
            ->values()
            ->all();
    }

    /**
     * @return list<array{name: string, mb: float, rows: int}>
     */
    private function tableSizes(): array
    {
        try {
            return DB::table('information_schema.tables')
                ->where('table_schema', DB::getDatabaseName())
                ->selectRaw('table_name as name, round((data_length + index_length) / 1048576, 1) as mb, table_rows as row_count')
                ->orderByDesc('mb')
                ->limit(8)
                ->get()
                ->map(fn ($table): array => [
                    'name' => (string) $table->name,
                    'mb' => (float) $table->mb,
                    'rows' => (int) $table->row_count,
                ])
                ->all();
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * @param  array<string, mixed>|null  $payload
     */
    private function flatten(?array $payload): string
    {
        if ($payload === null) {
            return '';
        }

        if (isset($payload['raw']) && is_string($payload['raw'])) {
            return $payload['raw'];
        }

        if (isset($payload['lines']) && is_array($payload['lines'])) {
            return implode("\n", array_map(
                fn ($line): string => is_string($line) ? $line : (string) json_encode($line),
                $payload['lines'],
            ));
        }

        return (string) json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    }

    private function num(mixed $value): ?int
    {
        return is_numeric($value) ? (int) round((float) $value) : null;
    }

    private function megabytes(mixed $bytes): ?int
    {
        return is_numeric($bytes) ? (int) round(((float) $bytes) / 1048576) : null;
    }

    private function percent(?int $used, ?int $limit): ?float
    {
        if ($used === null || $limit === null || $limit <= 0) {
            return null;
        }

        return round(min(100, ($used / $limit) * 100), 1);
    }

    private function toneFor(?float $value, int $threshold): string
    {
        if ($value === null) {
            return 'brand';
        }

        if ($value >= $threshold) {
            return 'danger';
        }

        return $value >= $threshold * 0.8 ? 'amber' : 'success';
    }
};
?>

<div
    class="mx-auto max-w-[1200px] px-4 py-10 md:px-6 md:py-16"
    wire:poll.30s="refresh"
>
    <div class="flex flex-col gap-3 md:flex-row md:items-end md:justify-between">
        <div class="space-y-2">
            <span class="chip">Superadmin</span>
            <h1 class="text-[30px] font-bold leading-[1.15] tracking-[-0.01em]">Server health</h1>
            <p class="max-w-2xl text-muted">
                Application and hosting health, sampled from this server and the control plane.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <x-ui.badge :tone="$serverLoading ? 'locked' : ($online ? 'free' : ($configured ? 'error' : 'locked'))">
                {{ $serverLoading ? 'Reading…' : ($online ? 'MCP connected' : ($configured ? 'MCP offline' : 'MCP not configured')) }}
            </x-ui.badge>

            <x-ui.button type="button" wire:click="refreshServer" wire:loading.attr="disabled" wire:target="refreshServer" variant="secondary" class="w-auto">
                <span wire:loading.remove wire:target="refreshServer">Refresh server</span>
                <span wire:loading wire:target="refreshServer">Reading…</span>
            </x-ui.button>
        </div>
    </div>

    <p class="mt-3 text-xs text-muted">
        @if ($lastUpdated)
            Application health updated {{ \Illuminate\Support\Carbon::parse($lastUpdated)->diffForHumans() }} · every 30 seconds.
        @else
            Waiting for the first reading.
        @endif
        @if ($serverCapturedAt)
            Server metrics read {{ \Illuminate\Support\Carbon::parse($serverCapturedAt)->diffForHumans() }}.
        @endif
    </p>

    @if ($alerts !== [])
        <div class="mt-6 space-y-2">
            @foreach ($alerts as $alert)
                <div
                    @class([
                        'flex items-start gap-3 rounded-control border px-4 py-3 text-sm',
                        'border-danger-bright bg-danger-soft text-danger-ink' => $alert['tone'] === 'danger',
                        'border-amber-soft bg-amber-soft text-amber-ink' => $alert['tone'] === 'amber',
                    ])
                    role="status"
                >
                    <svg class="mt-0.5 size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                        <path d="M12 9v4m0 4h.01M10.3 3.9 2.4 18a2 2 0 0 0 1.7 3h15.8a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                    <span>{{ $alert['text'] }}</span>
                </div>
            @endforeach
        </div>
    @endif

    @if (! $configured)
        <div class="card mt-6 p-5">
            <h2 class="text-lg font-bold">Connect the control plane</h2>
            <p class="mt-2 text-sm text-muted">
                Application health below works now. Server metrics, TLS, cron and logs need an MCP token in the environment.
            </p>
            <pre class="mt-3 overflow-x-auto rounded-control bg-code p-4 text-xs text-code-fg">OPS_MCP_URL=https://premium242.web-hosting.com/mcp
OPS_MCP_TOKEN=…</pre>
            <p class="mt-3 text-xs text-muted">
                The token is read-only through this page: only the {{ count(\App\Support\Ops\OpsClient::ALLOWED_TOOLS) }} allowlisted tools can be called.
            </p>
        </div>
    @endif

    @if ($serverLoading)
        <div class="mt-6 rounded-control border border-line bg-chip px-4 py-3 text-sm text-muted" role="status">
            Reading server metrics from the control plane. This can take up to 30 seconds.
        </div>
    @elseif ($configured && ! $serverLoaded)
        <div class="mt-6 rounded-control border border-line bg-chip px-4 py-3 text-sm text-muted" role="status">
            No server reading yet. The sampler records one every minute, or press
            <span class="font-medium text-fg">Refresh server</span>.
        </div>
    @endif

    <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @if ($serverLoading)
            @foreach (range(1, 6) as $placeholder)
                <div class="card p-4" wire:key="tile-skeleton-{{ $placeholder }}">
                    <div class="h-3 w-16 animate-pulse rounded-pill bg-chip"></div>
                    <div class="mt-3 h-7 w-24 animate-pulse rounded-control bg-chip"></div>
                    <div class="mt-3 h-1.5 w-full animate-pulse rounded-pill bg-chip"></div>
                </div>
            @endforeach
        @else
            @foreach ($this->tiles as $tile)
                <x-ops.tile
                    wire:key="tile-{{ $tile['label'] }}"
                    :label="$tile['label']"
                    :value="$tile['value']"
                    :unit="$tile['unit']"
                    :sub="$tile['sub']"
                    :percent="$tile['percent']"
                    :tone="$tile['tone']"
                />
            @endforeach
        @endif
    </div>

    <section class="card mt-8 p-5 md:p-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-xl font-bold">Metrics</h2>
                <p class="mt-1 text-sm text-muted">Averaged samples from the last {{ $range === '7d' ? '7 days' : '24 hours' }}.</p>
            </div>

            <div class="inline-flex rounded-control bg-chip p-1" role="group" aria-label="Chart range">
                @foreach (['24h' => '24 hours', '7d' => '7 days'] as $value => $label)
                    <button
                        type="button"
                        wire:click="$set('range', '{{ $value }}')"
                        aria-pressed="{{ $range === $value ? 'true' : 'false' }}"
                        class="rounded-control px-3 py-1.5 text-xs font-semibold text-muted transition aria-pressed:bg-raised aria-pressed:text-fg aria-pressed:shadow-soft"
                    >
                        {{ $label }}
                    </button>
                @endforeach
            </div>
        </div>

        <div class="mt-5 grid gap-5 lg:grid-cols-3">
            <x-ops.chart :points="$charts['cpu']['points'] ?? []" label="CPU" unit="%" :max="$charts['cpu']['max'] ?? 100" />
            <x-ops.chart :points="$charts['memory']['points'] ?? []" label="Memory" unit=" MB" :max="$charts['memory']['max'] ?? null" />
            <x-ops.chart :points="$charts['io']['points'] ?? []" label="Disk I/O" unit=" KB/s" :max="$charts['io']['max'] ?? null" />
        </div>
    </section>

    <div class="mt-8 grid gap-6 lg:grid-cols-2">
        <section class="card p-5 md:p-6">
            <h2 class="text-xl font-bold">Application</h2>

            <dl class="mt-4 space-y-3 text-sm">
                @php($db = $native['database'] ?? [])
                @php($cache = $native['cache'] ?? [])
                @php($queue = $native['queue'] ?? [])
                @php($scheduler = $native['scheduler'] ?? [])
                @php($storage = $native['storage'] ?? [])
                @php($r2 = $native['r2'] ?? [])
                @php($mail = $native['mail'] ?? [])

                <div class="flex flex-wrap items-center justify-between gap-x-3 gap-y-1">
                    <dt class="text-muted">Database</dt>
                    <dd class="flex min-w-0 flex-wrap items-center justify-end gap-2 font-medium">
                        <span class="size-2 rounded-full {{ ($db['connected'] ?? false) ? 'bg-success' : 'bg-danger-bright' }}"></span>
                        {{ ($db['connected'] ?? false) ? ($db['latency_ms'].' ms') : 'Unreachable' }}
                    </dd>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-x-3 gap-y-1">
                    <dt class="text-muted">Cache</dt>
                    <dd class="flex min-w-0 flex-wrap items-center justify-end gap-2 font-medium">
                        <span class="size-2 rounded-full {{ ($cache['healthy'] ?? false) ? 'bg-success' : 'bg-danger-bright' }}"></span>
                        {{ $cache['store'] ?? '—' }}{{ isset($cache['latency_ms']) ? ' · '.$cache['latency_ms'].' ms' : '' }}
                    </dd>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-x-3 gap-y-1">
                    <dt class="text-muted">Queue</dt>
                    <dd class="min-w-0 break-words text-right font-medium tabular-nums">
                        {{ $queue['pending'] ?? '—' }} waiting
                        @if (($queue['oldest_minutes'] ?? null) !== null)
                            · oldest {{ $queue['oldest_minutes'] }}m
                        @endif
                        @if (($queue['failed'] ?? 0) > 0)
                            · <span class="text-danger-ink">{{ $queue['failed'] }} failed</span>
                        @endif
                    </dd>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-x-3 gap-y-1">
                    <dt class="text-muted">Scheduler</dt>
                    <dd class="flex min-w-0 flex-wrap items-center justify-end gap-2 font-medium">
                        <span class="size-2 rounded-full {{ ($scheduler['running'] ?? false) ? 'bg-success' : 'bg-amber-ink' }}"></span>
                        {{ ($scheduler['running'] ?? false) ? 'Running' : 'Not running' }}
                        @if (($scheduler['minutes_ago'] ?? null) !== null)
                            <span class="text-muted">· {{ $scheduler['minutes_ago'] }}m ago</span>
                        @endif
                    </dd>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-x-3 gap-y-1">
                    <dt class="text-muted">Storage</dt>
                    <dd class="flex min-w-0 flex-wrap items-center justify-end gap-2 font-medium">
                        <span class="size-2 rounded-full {{ ($storage['writable'] ?? false) ? 'bg-success' : 'bg-danger-bright' }}"></span>
                        {{ ($storage['writable'] ?? false) ? 'Writable' : 'Not writable' }}
                        @if (($storage['free_mb'] ?? null) !== null)
                            <span class="text-muted">· {{ number_format((int) $storage['free_mb']) }} MB free</span>
                        @endif
                    </dd>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-x-3 gap-y-1">
                    <dt class="text-muted">Object storage</dt>
                    <dd class="flex min-w-0 flex-wrap items-center justify-end gap-2 font-medium">
                        @if (($r2['configured'] ?? false) === false)
                            <span class="text-muted">Not configured</span>
                        @else
                            <span class="size-2 rounded-full {{ ($r2['reachable'] ?? false) ? 'bg-success' : 'bg-danger-bright' }}"></span>
                            {{ ($r2['reachable'] ?? false) ? 'Reachable' : 'Unreachable' }}
                        @endif
                    </dd>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-x-3 gap-y-1">
                    <dt class="text-muted">Mail</dt>
                    <dd class="flex min-w-0 flex-wrap items-center justify-end gap-2 font-medium">
                        <span class="size-2 rounded-full {{ ($mail['queued_only'] ?? false) ? 'bg-amber-ink' : 'bg-success' }}"></span>
                        {{ $mail['mailer'] ?? '—' }}
                        <span class="text-muted">· {{ $mail['from'] ?? '—' }}</span>
                    </dd>
                </div>
            </dl>

            <dl class="mt-5 grid grid-cols-2 gap-3 border-t border-line pt-4 text-sm">
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-subtle">PHP</dt>
                    <dd class="mt-1 font-medium">{{ data_get($native, 'app.php', '—') }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-subtle">Laravel</dt>
                    <dd class="mt-1 font-medium">{{ data_get($native, 'app.laravel', '—') }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-subtle">Environment</dt>
                    <dd class="mt-1 font-medium">{{ data_get($native, 'app.environment', '—') }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-subtle">Load (1m)</dt>
                    <dd class="mt-1 min-w-0 break-words text-right font-medium tabular-nums">{{ data_get($native, 'host.load_1m', '—') }}</dd>
                </div>
            </dl>
        </section>

        <section class="card p-5 md:p-6">
            <h2 class="text-xl font-bold">Hosting</h2>

            <dl class="mt-4 space-y-3 text-sm">
                <div class="flex flex-wrap items-center justify-between gap-x-3 gap-y-1">
                    <dt class="text-muted">Domain</dt>
                    <dd class="min-w-0 break-words text-right font-medium">{{ $this->domain() }}</dd>
                </div>
                <div class="flex flex-wrap items-center justify-between gap-x-3 gap-y-1">
                    <dt class="text-muted">Site status</dt>
                    <dd class="flex min-w-0 flex-wrap items-center justify-end gap-2 font-medium">
                        @php($status = $this->siteStatus())
                        <span class="size-2 rounded-full {{ $status === 200 ? 'bg-success' : ($serverLoading ? 'bg-chip' : 'bg-danger-bright') }}"></span>
                        {{ $serverLoading ? 'Reading…' : ($status ?? '—') }}
                    </dd>
                </div>
                <div class="flex flex-wrap items-center justify-between gap-x-3 gap-y-1">
                    <dt class="text-muted">TLS expires in</dt>
                    <dd class="min-w-0 break-words text-right font-medium tabular-nums">{{ $serverLoading ? 'Reading…' : ($this->sslDays() === null ? '—' : $this->sslDays().' days') }}</dd>
                </div>
                <div class="flex flex-wrap items-center justify-between gap-x-3 gap-y-1">
                    <dt class="text-muted">Disk quota</dt>
                    <dd class="min-w-0 break-words text-right font-medium">
                        {{ $serverLoading ? 'Reading…' : (($this->limits['disk_limit_mb'] ?? 0) ? $this->limits['disk_limit_mb'].' MB' : 'Unlimited') }}
                    </dd>
                </div>
            </dl>

            <h3 class="mt-5 border-t border-line pt-4 text-sm font-semibold">Cron</h3>

            @if ($serverLoading)
                <p class="mt-2 text-sm text-muted">Reading…</p>
            @elseif ($cronRows === [])
                <p class="mt-2 text-sm text-muted">{{ $configured ? 'No cron jobs found.' : 'Needs the MCP token.' }}</p>
            @else
                <ul class="mt-2 space-y-2 text-sm">
                    @foreach ($cronRows as $row)
                        <li class="flex flex-col gap-1 sm:flex-row sm:items-start sm:justify-between sm:gap-3" wire:key="cron-{{ $loop->index }}">
                            <code class="block min-w-0 truncate text-xs text-muted" title="{{ $row['command'] }}">{{ $row['schedule'] }} · {{ $row['command'] }}</code>
                            <span class="shrink-0 text-xs {{ $row['enabled'] ? 'text-success' : 'text-muted' }}">{{ $row['enabled'] ? 'on' : 'off' }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>

    @if ($configured)
        <section class="card mt-6 p-5 md:p-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-xl font-bold">Logs</h2>

                <label class="flex items-center gap-2 text-sm">
                    <span class="text-muted">Source</span>
                    <select wire:model.live="logKind" class="field h-10 w-auto py-0">
                        @foreach (config('ops.logs.kinds') as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
            </div>

            @if (! $logsRequested)
                <p class="mt-3 text-sm text-muted">
                    Reading a log costs one control-plane call, so it loads on request.
                </p>
                <x-ui.button type="button" wire:click="loadLogs" wire:loading.attr="disabled" wire:target="loadLogs" variant="secondary" class="mt-3 w-auto">
                    <span wire:loading.remove wire:target="loadLogs">Load logs</span>
                    <span wire:loading wire:target="loadLogs">Reading…</span>
                </x-ui.button>
            @elseif (! $logs['available'])
                <p class="mt-3 text-sm text-muted">No log output available for this source.</p>
            @else
                <pre class="mt-3 max-h-96 overflow-auto rounded-control bg-code p-4 text-xs leading-relaxed text-code-fg">{{ $logs['text'] }}</pre>
            @endif
        </section>
    @endif

    <section class="card mt-6 p-5 md:p-6">
        <h2 class="text-xl font-bold">Database</h2>

        @if ($dbTables === [])
            <p class="mt-3 text-sm text-muted">No table data available.</p>
        @else
            <div class="mt-3 overflow-x-auto">
                <table class="w-full min-w-[420px] text-left text-sm">
                    <thead class="border-b border-line text-xs uppercase tracking-wide text-subtle">
                        <tr>
                            <th class="px-3 py-2 font-semibold">Table</th>
                            <th class="px-3 py-2 text-right font-semibold">Rows</th>
                            <th class="px-3 py-2 text-right font-semibold">Size</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($dbTables as $table)
                            <tr wire:key="db-{{ $table['name'] }}">
                                <td class="px-3 py-2 font-medium">{{ $table['name'] }}</td>
                                <td class="px-3 py-2 text-right tabular-nums">{{ number_format($table['rows']) }}</td>
                                <td class="px-3 py-2 text-right tabular-nums">{{ $table['mb'] }} MB</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <div class="mt-8">
        <x-ui.button href="{{ route('admin.dashboard') }}" wire:navigate variant="secondary" class="w-auto">Back to Admin</x-ui.button>
    </div>
</div>
