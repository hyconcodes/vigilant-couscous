<?php

use App\Enums\PostStatus;
use App\Models\Space;
use App\Models\Thread;
use App\Models\ThreadPost;
use App\Models\Topic;
use App\Models\User;
use Livewire\Livewire;

it('lets a superadmin create a space', function () {
    $admin = User::factory()->superadmin()->create();
    $topic = Topic::factory()->create();
    $this->actingAs($admin);

    Livewire::test('pages::admin.spaces.index')
        ->set('name', 'Web Development')
        ->set('description', 'Talk about HTML, CSS and JavaScript.')
        ->set('topicId', $topic->id)
        ->call('create')
        ->assertHasNoErrors();

    $space = Space::query()->where('name', 'Web Development')->firstOrFail();

    expect($space->is_active)->toBeTrue()
        ->and($space->topic_id)->toBe($topic->id)
        ->and($space->created_by)->toBe($admin->id);
});

it('forbids non-superadmins from managing spaces', function () {
    $mentor = User::factory()->mentor()->create();

    $this->actingAs($mentor)
        ->get(route('admin.spaces.index'))
        ->assertForbidden();
});

it('shows active spaces and hides closed ones', function () {
    $open = Space::factory()->create(['name' => 'Open Space']);
    $closed = Space::factory()->create(['name' => 'Closed Space', 'is_active' => false]);

    $this->get(route('community.index'))
        ->assertOk()
        ->assertSee($open->name)
        ->assertDontSee($closed->name);

    $this->get(route('community.space', $closed))->assertNotFound();
});

it('creates a thread and a reply in a space', function () {
    $user = User::factory()->create();
    $space = Space::factory()->create();
    $this->actingAs($user);

    Livewire::test('pages::community.space', ['space' => $space])
        ->set('title', 'How do I center a div?')
        ->set('body', 'I tried margin auto but it did not work. What should I check?')
        ->call('createThread')
        ->assertHasNoErrors();

    $thread = Thread::query()->firstOrFail();

    expect($thread->space_id)->toBe($space->id)
        ->and($thread->user_id)->toBe($user->id)
        ->and($thread->status)->toBe(PostStatus::Published);

    Livewire::test('pages::community.thread', ['space' => $space, 'thread' => $thread])
        ->set('body', 'Check that the element has a width before using margin auto.')
        ->call('reply')
        ->assertHasNoErrors();

    expect(ThreadPost::query()->where('thread_id', $thread->id)->count())->toBe(1);
});

it('hides a thread from other users after moderation', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $space = Space::factory()->create();
    $thread = Thread::factory()->for($space)->for($owner)->create([
        'status' => PostStatus::Hidden,
    ]);

    $this->actingAs($other)
        ->get(route('community.thread', ['space' => $space, 'thread' => $thread]))
        ->assertNotFound();

    $this->actingAs($owner)
        ->get(route('community.thread', ['space' => $space, 'thread' => $thread]))
        ->assertOk()
        ->assertSee('This thread is hidden');
});
