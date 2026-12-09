<?php

use App\Enums\Visibility;
use App\Models\Build;
use App\Models\Course;
use App\Models\Showcase;
use App\Models\User;

beforeEach(function () {
    config(['app.url' => 'https://praxcamp.test']);
});

it('sets canonical, robots, social tags and Course schema on a public Build', function () {
    $build = Build::factory()->published()->create([
        'title' => 'Build a Portfolio',
        'summary' => 'A practical Build for your first portfolio.',
    ]);

    $this->get(route('builds.show', $build))
        ->assertOk()
        ->assertSee('<title>Build a Portfolio: Praxcamp</title>', false)
        ->assertSee('<link rel="canonical" href="https://praxcamp.test/builds/'.$build->slug.'">', false)
        ->assertSee('<meta name="robots" content="index, follow">', false)
        ->assertSee('<meta property="og:url" content="https://praxcamp.test/builds/'.$build->slug.'">', false)
        ->assertSee('"@type":"Course"', false)
        ->assertSee('"name":"Build a Portfolio"', false);
});

it('sets metadata on Course and Community pages', function () {
    $course = Course::factory()->published()->create([
        'title' => 'Frontend Foundations',
        'summary' => 'Start with the basics of the web.',
    ]);

    $this->get(route('courses.show', $course))
        ->assertOk()
        ->assertSee('<title>Frontend Foundations: Praxcamp</title>', false)
        ->assertSee('<meta name="robots" content="index, follow">', false)
        ->assertSee('"@type":"Course"', false);

    $this->get(route('community.index'))
        ->assertOk()
        ->assertSee('<title>Community: Praxcamp</title>', false)
        ->assertSee('<meta name="robots" content="index, follow">', false);
});

it('indexes public Showcases but not unlisted or private ones', function () {
    $user = User::factory()->withProfile()->create();
    $public = Showcase::factory()->for($user)->create(['title' => 'Public Showcase']);
    $unlisted = Showcase::factory()->for($user)->unlisted()->create(['title' => 'Unlisted Showcase']);
    $private = Showcase::factory()->for($user)->private()->create(['title' => 'Private Showcase']);

    $this->get(route('portfolio.showcase', ['user' => $user->username, 'showcase' => $public]))
        ->assertOk()
        ->assertSee('<meta name="robots" content="index, follow">', false);

    $this->get(route('portfolio.showcase', ['user' => $user->username, 'showcase' => $unlisted]))
        ->assertOk()
        ->assertSee('<meta name="robots" content="noindex, nofollow">', false);

    $this->actingAs($user)
        ->get(route('portfolio.showcase', ['user' => $user->username, 'showcase' => $private]))
        ->assertOk()
        ->assertSee('<meta name="robots" content="noindex, nofollow">', false);
});

it('marks private application pages noindex', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertSee('<meta name="robots" content="noindex, nofollow">', false);

    $this->actingAs(User::factory()->create())
        ->get(route('me'))
        ->assertOk()
        ->assertSee('<meta name="robots" content="noindex, nofollow">', false);
});

it('includes public pages and public Showcases in the sitemap only', function () {
    $user = User::factory()->withProfile()->create();
    $publishedBuild = Build::factory()->published()->create(['title' => 'Published Build']);
    $draftBuild = Build::factory()->create(['title' => 'Draft Build']);
    $unlistedBuild = Build::factory()->published()->create([
        'title' => 'Unlisted Build',
        'visibility' => Visibility::Unlisted,
    ]);
    $publicShowcase = Showcase::factory()->for($user)->create();
    $unlistedShowcase = Showcase::factory()->for($user)->unlisted()->create();

    $this->get('/sitemap.xml')
        ->assertOk()
        ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
        ->assertSee(route('builds.show', $publishedBuild), false)
        ->assertDontSee(route('builds.show', $draftBuild), false)
        ->assertDontSee(route('builds.show', $unlistedBuild), false)
        ->assertSee(route('portfolio.showcase', ['user' => $user->username, 'showcase' => $publicShowcase]), false)
        ->assertDontSee(route('portfolio.showcase', ['user' => $user->username, 'showcase' => $unlistedShowcase]), false);
});

it('serves robots.txt with the sitemap URL and private paths disallowed', function () {
    expect(file_exists(public_path('robots.txt')))->toBeFalse();

    $this->get('/robots.txt')
        ->assertOk()
        ->assertSee('Sitemap: https://praxcamp.test/sitemap.xml')
        ->assertSee('Disallow: /studio')
        ->assertSee('Disallow: /admin');
});
