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
        'home' => 'Praxcamp Test: Learn Tech from Zero',
        'how-it-works' => 'How it works: Praxcamp Test',
        'pricing' => 'Pricing: Praxcamp Test',
        'become-a-mentor' => 'Become a mentor: Praxcamp Test',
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

it('adds organization, website and FAQ schema where the FAQ is visible', function () {
    $this->get(route('home'))
        ->assertSee('"@type":"Organization"', false)
        ->assertSee('"@type":"WebSite"', false)
        ->assertSee('"@type":"FAQPage"', false);

    $this->get(route('pricing'))->assertSee('"@type":"FAQPage"', false);
    $this->get(route('how-it-works'))->assertSee('"@type":"FAQPage"', false);
    $this->get(route('become-a-mentor'))->assertSee('"@type":"FAQPage"', false);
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

it('never renders an AI mentor character or invented proof', function () {
    $this->get(route('home'))
        ->assertDontSee('Ask Beth')
        ->assertDontSee('learning companion')
        ->assertDontSee('certificate')
        ->assertDontSee('leaderboard')
        ->assertDontSee('Verified');
});
