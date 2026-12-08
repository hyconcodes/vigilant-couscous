<?php

use App\Enums\Visibility;
use App\Models\Showcase;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

function portfolioUser(): User
{
    return User::factory()->withProfile()->create([
        'name' => 'Ada Okafor',
        'username' => 'ada_okafor',
    ]);
}

it('lists only public published Showcases to visitors', function () {
    $user = portfolioUser();

    $public = Showcase::factory()->for($user)->create(['title' => 'Public Portfolio Project']);
    $private = Showcase::factory()->for($user)->private()->create(['title' => 'Private Notes']);
    $unlisted = Showcase::factory()->for($user)->unlisted()->create(['title' => 'Unlisted Link Only']);
    $draft = Showcase::factory()->for($user)->draft()->create(['title' => 'Draft In Progress']);

    $this->get(route('portfolio.show', $user->username))
        ->assertOk()
        ->assertSee($public->title)
        ->assertDontSee($private->title)
        ->assertDontSee($unlisted->title)
        ->assertDontSee($draft->title);
});

it('shows the owner their private and unlisted published Showcases', function () {
    $user = portfolioUser();

    $public = Showcase::factory()->for($user)->create(['title' => 'Public Project']);
    $private = Showcase::factory()->for($user)->private()->create(['title' => 'Private Project']);
    $unlisted = Showcase::factory()->for($user)->unlisted()->create(['title' => 'Unlisted Project']);
    $draft = Showcase::factory()->for($user)->draft()->create(['title' => 'Draft Project']);

    $this->actingAs($user)
        ->get(route('portfolio.show', $user->username))
        ->assertOk()
        ->assertSee($public->title)
        ->assertSee($private->title)
        ->assertSee($unlisted->title)
        ->assertDontSee($draft->title);
});

it('lets anyone open a public or unlisted Showcase', function () {
    $user = portfolioUser();
    $public = Showcase::factory()->for($user)->create(['title' => 'Open Public Showcase']);
    $unlisted = Showcase::factory()->for($user)->unlisted()->create(['title' => 'Open Unlisted Showcase']);

    $this->get(route('portfolio.showcase', ['user' => $user->username, 'showcase' => $public]))
        ->assertOk()
        ->assertSee($public->title)
        ->assertSee('Learner-documented');

    $this->get(route('portfolio.showcase', ['user' => $user->username, 'showcase' => $unlisted]))
        ->assertOk()
        ->assertSee($unlisted->title);
});

it('protects private and draft Showcases', function () {
    $user = portfolioUser();
    $other = User::factory()->create();
    $private = Showcase::factory()->for($user)->private()->create();
    $draft = Showcase::factory()->for($user)->draft()->create();

    $this->get(route('portfolio.showcase', ['user' => $user->username, 'showcase' => $private]))
        ->assertNotFound();

    $this->actingAs($other)
        ->get(route('portfolio.showcase', ['user' => $user->username, 'showcase' => $private]))
        ->assertNotFound();

    $this->actingAs($user)
        ->get(route('portfolio.showcase', ['user' => $user->username, 'showcase' => $private]))
        ->assertOk();

    $this->actingAs($user)
        ->get(route('portfolio.showcase', ['user' => $user->username, 'showcase' => $draft]))
        ->assertOk();
});

it('does not serve a Showcase under another username', function () {
    $owner = portfolioUser();
    $other = User::factory()->create(['username' => 'someone_else']);
    $showcase = Showcase::factory()->for($owner)->create();

    $this->get(route('portfolio.showcase', ['user' => $other->username, 'showcase' => $showcase]))
        ->assertNotFound();
});

it('labels AI-assisted write-ups and learner-documented work', function () {
    $user = portfolioUser();
    $showcase = Showcase::factory()->for($user)->create([
        'title' => 'AI Assisted Showcase',
        'summary_ai' => 'Drafted from my own checkpoint answers.',
    ]);

    $this->get(route('portfolio.showcase', ['user' => $user->username, 'showcase' => $showcase]))
        ->assertOk()
        ->assertSee('Learner-documented')
        ->assertSee('AI-assisted write-up');
});

it('renders share metadata for a Showcase', function () {
    $user = portfolioUser();
    $showcase = Showcase::factory()->for($user)->create([
        'title' => 'Shareable Project',
        'summary_final' => 'A project worth sharing with employers.',
    ]);

    $this->get(route('portfolio.showcase', ['user' => $user->username, 'showcase' => $showcase]))
        ->assertOk()
        ->assertSee('<meta property="og:type" content="article">', false)
        ->assertSee('Shareable Project', false)
        ->assertSee('A project worth sharing', false);
});

it('enforces Showcase ownership policies', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $showcase = Showcase::factory()->for($owner)->create(['visibility' => Visibility::Private]);

    expect(Gate::forUser($owner)->allows('update', $showcase))->toBeTrue()
        ->and(Gate::forUser($other)->allows('update', $showcase))->toBeFalse()
        ->and(Gate::forUser($other)->allows('view', $showcase))->toBeFalse();
});
