<?php

use App\Enums\SettingKey;
use App\Models\Setting;
use App\Models\User;

beforeEach(function () {
    Setting::set(SettingKey::PlatformName, 'Praxcamp Test');

    config([
        'app.name' => 'Praxcamp Test',
        'app.url' => 'https://public.test',
        'legal.contact_email' => 'hello@public.test',
    ]);
});

it('renders every public page with one h1 and unique metadata', function () {
    $pages = [
        'home' => 'Praxcamp Test: Start from Zero. Learn by Building',
        'how-it-works' => 'How it works: Praxcamp Test',
        'pricing' => 'Pricing: Praxcamp Test',
        'terms' => 'Terms: Praxcamp Test',
        'privacy' => 'Privacy: Praxcamp Test',
        'contact' => 'Contact: Praxcamp Test',
    ];

    foreach ($pages as $route => $title) {
        $response = $this->get(route($route))->assertOk();

        $html = $response->getContent();

        expect(substr_count($html, '<h1'))->toBe(1)
            ->and($html)->toContain('<title>'.$title.'</title>')
            ->and($html)->toContain('<meta name="description" content="')
            ->and($html)->toContain('<link rel="canonical" href="https://public.test')
            ->and($html)->toContain('property="og:title"')
            ->and($html)->toContain('name="twitter:card"')
            ->and($html)->toContain('<meta name="robots" content="index, follow">');
    }
});

it('does not promote mentor recruitment on public marketing pages', function () {
    foreach (['home', 'how-it-works', 'pricing', 'contact'] as $route) {
        $html = $this->get(route($route))->assertOk()->getContent();

        expect($html)->not->toContain('Mentor')
            ->and($html)->not->toContain('mentor');
    }
});

it('adds organization, website and FAQ schema where the FAQ is visible', function () {
    $this->get(route('home'))
        ->assertSee('"@type":"Organization"', false)
        ->assertSee('"@type":"WebSite"', false)
        ->assertSee('"@type":"FAQPage"', false);

    $this->get(route('pricing'))->assertSee('"@type":"FAQPage"', false);
    $this->get(route('how-it-works'))->assertSee('"@type":"FAQPage"', false);
});

it('shows the right header actions for guests and signed-in visitors', function () {
    $this->get(route('home'))
        ->assertSee('Sign up')
        ->assertSee('Log in')
        ->assertSee('data-public-menu', false);

    $this->actingAs(User::factory()->create())
        ->get(route('home'))
        ->assertSee('Open the app')
        ->assertDontSee('Sign up');
});

it('promotes Beth and does not promote mentor recruitment', function () {
    $this->get(route('home'))
        ->assertSee('Beth')
        ->assertSee('Stuck mid-Step? Ask Beth.')
        ->assertDontSee('Become a mentor')
        ->assertDontSee('Mentors when you are stuck')
        ->assertDontSee('Ask a mentor')
        ->assertDontSee('certificate')
        ->assertDontSee('leaderboard')
        ->assertDontSee('Verified');
});

it('uses the public theme toggle selected by the admin', function () {
    Setting::set(SettingKey::PublicThemeToggle, 'lamp');

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('data-theme-variant="lamp"', false)
        ->assertSee('data-theme-lamp', false)
        ->assertDontSee('xmas-light', false);

    Setting::set(SettingKey::PublicThemeToggle, 'xmas');

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('data-theme-variant="xmas"', false)
        ->assertSee('xmas-light', false);

    Setting::set(SettingKey::PublicThemeToggle, 'celestial');

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('data-theme-variant="celestial"', false)
        ->assertSee('data-theme-celestial', false)
        ->assertSee('celestial-sun', false)
        ->assertSee('celestial-moon', false);
});

it('redirects the retired mentor recruitment page home', function () {
    $this->get('/become-a-mentor')->assertRedirect(route('home'));
});
