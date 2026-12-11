<?php

use App\Enums\BlockType;
use App\Models\Build;
use App\Models\Step;
use App\Models\User;
use App\Support\Content\BlockSchema;

it('shows the paywall on a pass-only player without an active pass', function () {
    $build = Build::factory()->published()->passOnly()->create();
    Step::factory()->for($build)->create([
        'position' => 1,
        'title' => 'First step',
        'blocks' => [BlockSchema::blank(BlockType::Text), BlockSchema::blank(BlockType::Checkpoint)],
    ]);

    $this->get(route('learn.show', $build))
        ->assertOk()
        ->assertSee('Unlock with a pass');

    $this->actingAs(User::factory()->create())
        ->get(route('learn.show', $build))
        ->assertOk()
        ->assertSee('Unlock with a pass');
});

it('opens a free-preview step without a pass', function () {
    $build = Build::factory()->published()->passOnly()->create();

    Step::factory()->for($build)->create([
        'position' => 1,
        'title' => 'Free intro',
        'is_free_preview' => true,
        'blocks' => [BlockSchema::blank(BlockType::Text)],
    ]);

    $this->actingAs(User::factory()->create())
        ->get(route('learn.show', ['build' => $build, 'step' => 1]))
        ->assertOk()
        ->assertSee('Free intro');
});

it('lets the owner read every step of their build without a pass', function () {
    $build = Build::factory()->published()->passOnly()->create();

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

it('lets any learner read every step of a free build', function () {
    $build = Build::factory()->published()->withSteps(2)->create();

    $this->actingAs(User::factory()->create())
        ->get(route('learn.show', ['build' => $build, 'step' => 2]))
        ->assertOk();
});
