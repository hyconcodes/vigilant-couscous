<?php

use App\Enums\PublisherGuideResponse;
use App\Models\PublisherGuideAcknowledgement;
use App\Models\User;
use Livewire\Livewire;

it('shows the publisher guide to mentors only', function () {
    $mentor = User::factory()->mentor()->create();
    $learner = User::factory()->create();

    $this->get(route('studio.guide'))->assertRedirect(route('login'));

    $this->actingAs($learner)
        ->get(route('studio.guide'))
        ->assertForbidden();

    $this->actingAs($mentor)
        ->get(route('studio.guide'))
        ->assertOk()
        ->assertSee('What makes up Praxmind')
        ->assertSee('How to write a Course')
        ->assertSee('How Beth can help you')
        ->assertSee('I agree');
});

it('prompts first-time publishers from the Studio dashboard', function () {
    $mentor = User::factory()->mentor()->create();
    $this->actingAs($mentor);

    Livewire::test('pages::studio.dashboard')
        ->assertSee('Read the Publisher guide')
        ->assertSee('Open the guide');
});

it('records agreement and shows it in Studio', function () {
    $mentor = User::factory()->mentor()->create();
    $this->actingAs($mentor);

    Livewire::test('pages::studio.guide')
        ->call('agree')
        ->assertHasNoErrors()
        ->assertSee('You agreed on');

    $acknowledgement = PublisherGuideAcknowledgement::query()->where('user_id', $mentor->id)->firstOrFail();

    expect($acknowledgement->status)->toBe(PublisherGuideResponse::Agreed)
        ->and($acknowledgement->version)->toBe('v1')
        ->and($acknowledgement->acknowledged_at)->not->toBeNull();

    Livewire::test('pages::studio.dashboard')
        ->assertSee('Publisher guide agreed')
        ->assertDontSee('Read the Publisher guide');
});

it('records a decline without blocking Studio', function () {
    $mentor = User::factory()->mentor()->create();
    $this->actingAs($mentor);

    Livewire::test('pages::studio.guide')
        ->call('decline')
        ->assertHasNoErrors()
        ->assertSee('You declined on');

    expect(PublisherGuideAcknowledgement::query()->where('user_id', $mentor->id)->firstOrFail()->status)
        ->toBe(PublisherGuideResponse::Declined);

    Livewire::test('pages::studio.dashboard')
        ->assertSee('You declined the Publisher guide')
        ->assertSee('Studio is still open')
        ->assertSee('Read it again');
});

it('lets a publisher change their response later', function () {
    $mentor = User::factory()->mentor()->create();
    $this->actingAs($mentor);

    Livewire::test('pages::studio.guide')->call('agree')->assertHasNoErrors();
    Livewire::test('pages::studio.guide')->call('decline')->assertHasNoErrors();

    $rows = PublisherGuideAcknowledgement::query()->where('user_id', $mentor->id)->get();

    expect($rows)->toHaveCount(1)
        ->and($rows->first()->status)->toBe(PublisherGuideResponse::Declined);

    Livewire::test('pages::studio.guide')->call('agree')->assertHasNoErrors();

    expect(PublisherGuideAcknowledgement::query()->where('user_id', $mentor->id)->firstOrFail()->status)
        ->toBe(PublisherGuideResponse::Agreed);
});
