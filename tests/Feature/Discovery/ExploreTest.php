<?php

use App\Enums\Visibility;
use App\Models\Build;
use App\Models\Course;
use App\Models\Path;
use App\Models\Playlist;
use App\Models\Topic;
use Livewire\Livewire;

it('shows published discovery content and hides drafts', function () {
    $published = Build::factory()->published()->create(['title' => 'Published Build Alpha']);
    $draft = Build::factory()->create(['title' => 'Draft Build Beta']);

    $this->get(route('explore'))->assertOk()
        ->assertSee($published->title)
        ->assertDontSee($draft->title);
});

it('shows content immediately with topic sections instead of a blocking form', function () {
    $topic = Topic::factory()->create(['name' => 'Web development']);
    $build = Build::factory()->published()->create([
        'title' => 'A Published Starter Build',
        'topic_id' => $topic->id,
    ]);

    $this->get(route('explore'))
        ->assertOk()
        ->assertSee($build->title)
        ->assertSee('Start with Web development')
        ->assertSee('View all');
});

it('features the published Zero Path over a newer Build', function () {
    $topic = Topic::factory()->create(['name' => 'Web development']);
    $zero = Path::factory()->published()->create([
        'slug' => Path::ZERO_SLUG,
        'title' => 'Zero Path',
        'topic_id' => $topic->id,
    ]);
    Build::factory()->published()->create([
        'title' => 'Newer Free Build',
        'topic_id' => $topic->id,
    ]);

    $this->get(route('explore'))
        ->assertOk()
        ->assertSeeInOrder(['Start here', $zero->title])
        ->assertSee('Zero Path');
});

it('falls back to the newest free Build when there is no Zero Path', function () {
    $topic = Topic::factory()->create(['name' => 'Web development']);
    Build::factory()->paid()->published()->create([
        'title' => 'Paid Build',
        'topic_id' => $topic->id,
        'published_at' => now()->subDay(),
    ]);
    $free = Build::factory()->published()->create([
        'title' => 'Newest Free Build',
        'topic_id' => $topic->id,
    ]);

    $this->get(route('explore'))
        ->assertOk()
        ->assertSeeInOrder(['Featured', $free->title]);
});

it('opens the advanced filters without hiding the content behind a block', function () {
    Build::factory()->published()->create();

    Livewire::test('pages::explore.index')
        ->assertSet('showFilters', false)
        ->call('toggleFilters')
        ->assertSet('showFilters', true)
        ->assertSee('Show results')
        ->call('toggleFilters')
        ->assertSet('showFilters', false);
});

it('filters explore results by type', function () {
    $build = Build::factory()->published()->create();
    $course = Course::factory()->published()->create();
    $path = Path::factory()->published()->create();
    $playlist = Playlist::factory()->published()->create();

    Livewire::test('pages::explore.index')
        ->set('type', 'path')
        ->assertSee($path->title)
        ->assertDontSee($build->title)
        ->assertDontSee($course->title)
        ->assertDontSee($playlist->title);
});

it('filters explore results by topic and search', function () {
    $frontend = Topic::factory()->create(['name' => 'Frontend']);
    $backend = Topic::factory()->create(['name' => 'Backend']);

    $matched = Build::factory()->published()->create([
        'title' => 'Unique Searchable Title',
        'topic_id' => $frontend->id,
    ]);
    $other = Build::factory()->published()->create([
        'title' => 'Something Else',
        'topic_id' => $backend->id,
    ]);

    Livewire::test('pages::explore.index')
        ->set('topic', (string) $frontend->id)
        ->assertSee($matched->title)
        ->assertDontSee($other->title)
        ->set('topic', 'all')
        ->set('search', 'Unique Searchable')
        ->assertSee($matched->title)
        ->assertDontSee($other->title);
});

it('does not list private builds in explore', function () {
    $private = Build::factory()->published()->create([
        'title' => 'Private Learner Build',
        'visibility' => Visibility::Private,
    ]);

    Livewire::test('pages::explore.index')
        ->assertDontSee($private->title);
});

it('clears explore filters', function () {
    Build::factory()->published()->create();

    Livewire::test('pages::explore.index')
        ->set('type', 'course')
        ->set('search', 'nothing here')
        ->call('resetFilters')
        ->assertSet('type', 'all')
        ->assertSet('search', '');
});
