<?php

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;

it('forbids non-superadmins from the audit log', function () {
    $learner = User::factory()->create();

    expect(Gate::forUser($learner)->allows('viewAny', AuditLog::class))->toBeFalse();
});

it('lets a superadmin view the audit log', function () {
    $admin = User::factory()->superadmin()->create();

    AuditLog::query()->create([
        'actor_id' => $admin->id,
        'action' => 'test.action',
        'meta' => ['hello' => 'world'],
        'ip_address' => '127.0.0.1',
    ]);

    $this->actingAs($admin);

    Livewire::test('pages::admin.audit-log')
        ->assertSee('test.action')
        ->assertSee('Audit log');
});
