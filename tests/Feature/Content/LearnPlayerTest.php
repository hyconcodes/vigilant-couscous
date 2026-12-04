<?php

use App\Enums\BlockType;
use App\Models\Build;
use App\Models\Step;
use App\Support\Content\BlockSchema;

it('lets a guest read a free build in the player', function () {
    $build = Build::factory()->published()->create();
    Step::factory()->for($build)->create([
        'position' => 1,
        'title' => 'First free step',
        'blocks' => [BlockSchema::blank(BlockType::Text), BlockSchema::blank(BlockType::Checkpoint)],
    ]);

    $this->get(route('learn.show', $build))
        ->assertOk()
        ->assertSee('First free step');
});

it('only exposes free preview steps of a paid build to guests', function () {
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

    Step::factory()->for($build)->create([
        'position' => 2,
        'title' => 'Paid deep dive',
        'is_free_preview' => false,
        'blocks' => [BlockSchema::blank(BlockType::Text)],
    ]);

    $this->get(route('learn.show', ['build' => $build, 'step' => 1]))
        ->assertOk()
        ->assertSee('Free intro');

    $this->get(route('learn.show', ['build' => $build, 'step' => 2]))
        ->assertForbidden();
});

it('lets the owner read every step of their paid build', function () {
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
