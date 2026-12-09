<?php

use App\Enums\BlockType;
use App\Models\Build;
use App\Models\Step;
use App\Models\User;
use App\Support\Content\BlockSchema;

it('requires a subscription to open the player', function () {
    $build = Build::factory()->published()->create();
    Step::factory()->for($build)->create([
        'position' => 1,
        'title' => 'First step',
        'blocks' => [BlockSchema::blank(BlockType::Text), BlockSchema::blank(BlockType::Checkpoint)],
    ]);

    $this->get(route('learn.show', $build))->assertForbidden();

    $this->actingAs(User::factory()->create())
        ->get(route('learn.show', $build))
        ->assertForbidden();

    $this->actingAs(User::factory()->subscribed()->create())
        ->get(route('learn.show', $build))
        ->assertOk()
        ->assertSee('First step');
});

it('does not let a free preview bypass the subscription', function () {
    $build = Build::factory()->paid()->create([
        'status' => 'published',
        'published_at' => now(),
    ]);

    Step::factory()->for($build)->create([
        'position' => 1,
        'title' => 'Free intro',
        'is_free_preview' => true,
        'blocks' => [BlockSchema::blank(BlockType::Text)],
    ]);

    $this->actingAs(User::factory()->create())
        ->get(route('learn.show', ['build' => $build, 'step' => 1]))
        ->assertForbidden();
});

it('lets the owner read every step of their build without a subscription', function () {
    $build = Build::factory()->paid()->create([
        'status' => 'published',
        'published_at' => now(),
    ]);

    Step::factory()->for($build)->create([
        'position' => 1,
        'title' => 'Owner step',
        'is_free_preview' => false,
        'blocks' => [BlockSchema::blank(BlockType::Text)],
    ]);

    $this->actingAs($build->owner)
        ->get(route('learn.show', ['build' => $build, 'step' => 1]))
        ->assertOk()
        ->assertSee('Owner step');
});

it('lets a subscribed learner read every step', function () {
    $build = Build::factory()->published()->withSteps(2)->create();

    $this->actingAs(User::factory()->subscribed()->create())
        ->get(route('learn.show', ['build' => $build, 'step' => 2]))
        ->assertOk();
});
