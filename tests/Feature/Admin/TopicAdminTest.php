<?php

use App\Models\Build;
use App\Models\Topic;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;

it('lets a superadmin create a topic', function () {
    $admin = User::factory()->superadmin()->create();
    $this->actingAs($admin);

    Livewire::test('pages::admin.topics.index')
        ->set('newName', 'Cloud computing')
        ->call('create')
        ->assertHasNoErrors();

    $this->assertDatabaseHas('topics', ['name' => 'Cloud computing', 'slug' => 'cloud-computing']);
    $this->assertDatabaseHas('audit_logs', ['action' => 'topic.created']);
});

it('forbids non-superadmins from managing topics', function () {
    $learner = User::factory()->create();

    expect(Gate::forUser($learner)->allows('create', Topic::class))->toBeFalse();

    $this->actingAs($learner)
        ->get(route('admin.topics.index'))
        ->assertForbidden();
});

it('forbids deleting a topic used by a build', function () {
    $admin = User::factory()->superadmin()->create();
    $topic = Topic::factory()->create();
    Build::factory()->create(['topic_id' => $topic->id]);

    expect(Gate::forUser($admin)->allows('delete', $topic))->toBeFalse();
});
