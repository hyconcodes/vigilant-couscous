<?php

use App\Models\AuditLog;
use App\Models\Space;
use App\Models\Thread;
use App\Models\ThreadPost;
use App\Models\User;
use Livewire\Livewire;

it('replaces the old security space with the three starter spaces', function () {
    expect(Space::query()->where('slug', 'security-venerabillities')->exists())->toBeFalse()
        ->and(Space::query()->whereIn('slug', ['introductions', 'build-help', 'show-your-work'])->count())->toBe(3);
});

it('lets the superadmin delete a space from the community page', function () {
    $admin = User::factory()->superadmin()->create();
    $space = Space::factory()->create(['name' => 'Delete This Space']);
    $thread = Thread::factory()->for($space)->create();
    ThreadPost::factory()->for($thread)->create();

    $this->actingAs($admin);

    Livewire::test('pages::community.index')
        ->call('deleteSpace', $space->id)
        ->assertHasNoErrors();

    expect(Space::query()->find($space->id))->toBeNull()
        ->and(Thread::query()->find($thread->id))->toBeNull()
        ->and(AuditLog::query()->where('action', 'space.deleted')->exists())->toBeTrue();
});

it('lets the superadmin delete a thread and its replies from a space', function () {
    $admin = User::factory()->superadmin()->create();
    $space = Space::factory()->create();
    $thread = Thread::factory()->for($space)->create();
    $post = ThreadPost::factory()->for($thread)->create();

    $this->actingAs($admin);

    Livewire::test('pages::community.space', ['space' => $space])
        ->call('deleteThread', $thread->id)
        ->assertHasNoErrors();

    expect(Thread::query()->find($thread->id))->toBeNull()
        ->and(ThreadPost::query()->find($post->id))->toBeNull()
        ->and(AuditLog::query()->where('action', 'thread.deleted')->exists())->toBeTrue();
});

it('lets the superadmin delete a reply while reading a thread', function () {
    $admin = User::factory()->superadmin()->create();
    $space = Space::factory()->create();
    $thread = Thread::factory()->for($space)->create();
    $post = ThreadPost::factory()->for($thread)->create();

    $this->actingAs($admin);

    Livewire::test('pages::community.thread', ['space' => $space, 'thread' => $thread])
        ->call('deletePost', $post->id)
        ->assertHasNoErrors();

    expect(ThreadPost::query()->find($post->id))->toBeNull()
        ->and(AuditLog::query()->where('action', 'thread_post.deleted')->exists())->toBeTrue();
});

it('does not let a learner delete another learner thread', function () {
    $learner = User::factory()->create();
    $space = Space::factory()->create();
    $thread = Thread::factory()->for($space)->create();

    $this->actingAs($learner);

    Livewire::test('pages::community.space', ['space' => $space])
        ->call('deleteThread', $thread->id)
        ->assertForbidden();

    expect(Thread::query()->find($thread->id))->not->toBeNull();
});
