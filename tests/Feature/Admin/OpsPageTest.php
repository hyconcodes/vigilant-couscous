<?php

use App\Enums\Role;
use App\Models\User;
use App\Support\Ops\OpsClient;
use Livewire\Livewire;

beforeEach(function () {
    config([
        'ops.mcp.domain' => 'praxcamp.test',
        'mcp.clients.namecheap.token' => null,
        'filesystems.disks.r2.key' => null,
        'filesystems.disks.r2.bucket' => null,
    ]);
});

function fakeOpsClient(): OpsClient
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
                'cpu_used_percent' => 42,
                'cpu_limit_percent' => 200,
                'phys_mem_used_bytes' => 512 * 1048576,
                'phys_mem_limit_bytes' => 2048 * 1048576,
                'disk_used_mb' => 3250,
                'disk_limit_mb' => 0,
                'inodes_used' => 477,
                'inode_limit' => 300000,
                'num_proc_used' => 16,
                'num_proc_limit' => 200,
                'io_used_kbps' => 7,
            ];
        }

        public function siteHealth(): ?array
        {
            return [
                'domains' => [[
                    'domain' => 'praxcamp.test',
                    'status_code' => 200,
                    'ssl_days_left' => 120,
                ]],
            ];
        }

        public function cronJobs(): ?array
        {
            return ['jobs' => [[
                'schedule' => '* * * * *',
                'executable' => 'php',
                'args' => ['artisan', 'schedule:run'],
                'enabled' => true,
            ]]];
        }

        public function logTail(string $domain, string $kind, int $lines): ?array
        {
            return ['raw' => 'no errors today'];
        }
    };
}

it('forbids learners from the ops dashboard', function () {
    $learner = User::factory()->create(['role' => Role::Learner]);

    $this->actingAs($learner)
        ->get(route('admin.ops'))
        ->assertForbidden();
});

it('renders application health without an mcp token', function () {
    $admin = User::factory()->superadmin()->create();

    $this->actingAs($admin)
        ->get(route('admin.ops'))
        ->assertOk()
        ->assertSee('Server health')
        ->assertSee('Application')
        ->assertSee('Connect the control plane')
        ->assertSee('MCP not configured');
});

it('renders server metrics once the control plane answers', function () {
    $admin = User::factory()->superadmin()->create();

    app()->instance(OpsClient::class, fakeOpsClient());

    Livewire::actingAs($admin)
        ->test('pages::admin.ops')
        ->call('loadServer')
        ->assertSee('MCP connected')
        ->assertSee('of 200% allowance')
        ->assertSee('schedule:run')
        ->call('loadLogs')
        ->assertSee('no errors today');
});

it('never exposes mutating mcp tools', function () {
    $forbidden = [
        'exec_run', 'exec_run_background', 'fs_write', 'fs_edit', 'fs_delete', 'fs_rmdir',
        'db_create', 'db_delete', 'cron_create', 'cron_delete', 'cron_run_now',
        'git_deploy', 'git_restore', 'git_forget', 'task_run', 'task_stop',
        'node_app', 'node_deploy', 'python_app', 'wordpress_wpcli_run',
    ];

    expect(array_intersect($forbidden, OpsClient::ALLOWED_TOOLS))->toBe([])
        ->and(config('mcp.clients.namecheap.tools.only'))->toBe(OpsClient::ALLOWED_TOOLS);
});
