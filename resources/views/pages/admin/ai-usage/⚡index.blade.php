<?php

use App\Ai\AiQuota;
use App\Enums\AiGenerationKind;
use App\Enums\AiGenerationStatus;
use App\Models\AiGeneration;
use App\Support\PlatformSettings;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    public function mount(): void
    {
        Gate::authorize('access-admin');
    }

    #[Computed]
    public function generations()
    {
        return AiGeneration::query()
            ->with('user')
            ->latest()
            ->limit(50)
            ->get();
    }

    #[Computed]
    public function summary(): array
    {
        return [
            'today' => AiGeneration::query()->whereDate('created_at', today())->count(),
            'succeeded' => AiGeneration::query()->where('status', AiGenerationStatus::Succeeded->value)->whereDate('created_at', today())->count(),
            'failed' => AiGeneration::query()->where('status', AiGenerationStatus::Failed->value)->whereDate('created_at', today())->count(),
        ];
    }

    #[Computed]
    public function provider(): array
    {
        $name = (string) config('ai.default');
        $config = (array) config("ai.providers.{$name}", []);
        $quota = app(AiQuota::class);

        return [
            'name' => $name,
            'driver' => $config['driver'] ?? 'unknown',
            'model' => config('ai.model') ?: data_get($config, 'models.text.default'),
            'endpoint' => $config['url'] ?? null,
            'key_configured' => filled($config['key'] ?? null),
            'configured' => filled($config['key'] ?? null) && (filled(config('ai.model')) || filled(data_get($config, 'models.text.default'))),
            'queue' => (string) config('queue.default'),
            'assistant_name' => app(PlatformSettings::class)->assistantName(),
            'assistant_avatar' => app(PlatformSettings::class)->assistantAvatarUrl(),
            'learner_quota' => $quota->limit(AiGenerationKind::LearnerBuild),
            'assist_quota' => $quota->limit(AiGenerationKind::PublisherDraft),
            'config' => $this->redact($config),
            'prompts' => [
                'build-draft-learner.system.md',
                'build-draft-publisher.system.md',
                'showcase-writeup.system.md',
                'step-blocks.system.md',
                'job-plan.system.md',
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $config
     * @return array<string, mixed>
     */
    private function redact(array $config): array
    {
        foreach ($config as $key => $value) {
            if (is_array($value)) {
                $config[$key] = $this->redact($value);

                continue;
            }

            if (is_string($key) && preg_match('/key|secret|token|password/i', $key) === 1) {
                $config[$key] = '••••••';
            }
        }

        return $config;
    }
};
?>

<div class="mx-auto max-w-[1200px] px-4 py-10 md:px-6 md:py-16">
    <div class="flex flex-col gap-3 md:flex-row md:items-end md:justify-between">
        <div class="space-y-2">
            <span class="chip">Superadmin</span>
            <h1 class="text-[30px] font-bold leading-[1.15] tracking-[-0.01em]">AI usage</h1>
            <p class="max-w-2xl text-muted">Recent generations, token counts, latency and failures.</p>
        </div>
        <x-ui.button href="{{ route('admin.dashboard') }}" wire:navigate variant="secondary" class="w-auto">Back to Admin</x-ui.button>
    </div>

    <div class="mt-8 grid gap-4 sm:grid-cols-3">
        <div class="card p-5">
            <p class="text-sm text-muted">Generations today</p>
            <p class="mt-2 text-3xl font-bold tabular-nums">{{ $this->summary['today'] }}</p>
        </div>
        <div class="card p-5">
            <p class="text-sm text-muted">Succeeded today</p>
            <p class="mt-2 text-3xl font-bold tabular-nums">{{ $this->summary['succeeded'] }}</p>
        </div>
        <div class="card p-5">
            <p class="text-sm text-muted">Failed today</p>
            <p class="mt-2 text-3xl font-bold tabular-nums">{{ $this->summary['failed'] }}</p>
        </div>
    </div>

    <section class="card mt-8 p-5 md:p-6">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <span class="chip">Active provider</span>
                <h2 class="mt-2 text-xl font-bold">{{ $this->provider['name'] }}</h2>
                <p class="mt-1 text-sm text-muted">
                    Feature code reads this provider and model from environment config. No vendor or model is hardcoded.
                </p>
            </div>
            @if ($this->provider['configured'])
                <x-ui.badge tone="free">Configured</x-ui.badge>
            @else
                <x-ui.badge tone="error">Needs configuration</x-ui.badge>
            @endif
        </div>

        <dl class="mt-5 grid gap-4 text-sm sm:grid-cols-2 lg:grid-cols-3">
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-subtle">Assistant</dt>
                <dd class="mt-1 flex items-center gap-2 font-medium">
                    <img src="{{ $this->provider['assistant_avatar'] }}" alt="" class="size-7 rounded-full object-cover">
                    {{ $this->provider['assistant_name'] }}
                </dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-subtle">Driver</dt>
                <dd class="mt-1 font-medium">{{ $this->provider['driver'] }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-subtle">Text model</dt>
                <dd class="mt-1 font-medium">{{ $this->provider['model'] ?? 'Not set' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-subtle">Endpoint</dt>
                <dd class="mt-1 truncate font-medium" title="{{ $this->provider['endpoint'] ?? 'Provider default' }}">
                    {{ $this->provider['endpoint'] ?? 'Provider default' }}
                </dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-subtle">API key</dt>
                <dd class="mt-1 font-medium">{{ $this->provider['key_configured'] ? 'Configured' : 'Missing' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-subtle">Queue connection</dt>
                <dd class="mt-1 font-medium">{{ $this->provider['queue'] }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-subtle">Daily quotas</dt>
                <dd class="mt-1 font-medium">
                    {{ $this->provider['learner_quota'] ?? '∞' }} learner Builds ·
                    {{ $this->provider['assist_quota'] ?? '∞' }} publisher assists
                </dd>
            </div>
        </dl>

        <div class="mt-5 flex flex-wrap gap-2">
            @foreach ($this->provider['prompts'] as $prompt)
                <span class="chip">{{ $prompt }}</span>
            @endforeach
        </div>

        <details class="mt-5">
            <summary class="cursor-pointer text-sm font-medium text-brand-fg">Full provider configuration (secrets redacted)</summary>
            <pre class="mt-3 overflow-x-auto rounded-control bg-code p-4 text-xs leading-relaxed text-code-fg">{{ json_encode($this->provider['config'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
        </details>

        <p class="mt-4 text-xs text-muted">
            Set <code>AI_PROVIDER</code>, <code>AI_MODEL</code> and the matching provider key in the environment.
            Run a queue worker so generation jobs and webhooks process.
        </p>
    </section>

    <section class="mt-8">
        <h2 class="text-xl font-bold">Recent generations</h2>

        @if ($this->generations->isEmpty())
            <div class="card mt-4 p-6 text-sm text-muted">No AI generations yet.</div>
        @else
            <div class="card mt-4 overflow-x-auto">
                <table class="w-full min-w-[760px] text-left text-sm">
                    <thead class="border-b border-line text-xs uppercase tracking-wide text-subtle">
                        <tr>
                            <th class="px-4 py-3 font-semibold">User</th>
                            <th class="px-4 py-3 font-semibold">Kind</th>
                            <th class="px-4 py-3 font-semibold">Status</th>
                            <th class="px-4 py-3 font-semibold">Model</th>
                            <th class="px-4 py-3 text-right font-semibold">Tokens</th>
                            <th class="px-4 py-3 text-right font-semibold">Latency</th>
                            <th class="px-4 py-3 font-semibold">When</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($this->generations as $generation)
                            <tr wire:key="ai-generation-{{ $generation->id }}">
                                <td class="px-4 py-3">
                                    <p class="font-medium">{{ $generation->user?->name ?? 'Deleted user' }}</p>
                                    @if ($generation->error)
                                        <p class="mt-1 max-w-[260px] truncate text-xs text-danger-ink" title="{{ $generation->error }}">{{ $generation->error }}</p>
                                    @endif
                                </td>
                                <td class="px-4 py-3">{{ $generation->kind->label() }}</td>
                                <td class="px-4 py-3">
                                    <x-ui.badge :tone="$generation->status === AiGenerationStatus::Succeeded ? 'free' : ($generation->status === AiGenerationStatus::Failed ? 'error' : 'locked')">
                                        {{ $generation->status->label() }}
                                    </x-ui.badge>
                                </td>
                                <td class="px-4 py-3 text-muted">{{ $generation->model ?? '—' }}</td>
                                <td class="px-4 py-3 text-right tabular-nums">
                                    {{ $generation->tokens_in === null ? '—' : $generation->tokens_in.' / '.$generation->tokens_out }}
                                </td>
                                <td class="px-4 py-3 text-right tabular-nums">{{ $generation->latency_ms === null ? '—' : $generation->latency_ms.' ms' }}</td>
                                <td class="px-4 py-3 text-muted">{{ $generation->created_at?->format('j M, H:i') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</div>
