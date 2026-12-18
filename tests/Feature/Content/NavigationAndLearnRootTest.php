<?php

use App\Models\Build;
use App\Models\User;

it('shows the desktop account menu with logout and compact navigation', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('me'))
        ->assertOk()
        ->assertSee('Open account menu')
        ->assertSee('My learning')
        ->assertSee('Log out');
});

it('renders the learn page as one livewire root containing the checkpoint actions', function () {
    $user = User::factory()->create();
    $build = Build::factory()->published()->withSteps(1)->create();

    $html = $this->actingAs($user)
        ->get(route('learn.show', $build))
        ->assertOk()
        ->getContent();

    $dom = new DOMDocument;
    libxml_use_internal_errors(true);
    $dom->loadHTML($html);
    libxml_clear_errors();

    $xpath = new DOMXPath($dom);
    $root = $xpath->query('//*[@*[name()="wire:name"]="pages::learn.show"]')->item(0);

    expect($root)->not->toBeNull()
        ->and($root->textContent)->toContain('Mark step done')
        ->and($root->textContent)->toContain('Checkpoint');
});
