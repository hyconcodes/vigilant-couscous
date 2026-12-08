<?php

use App\Actions\Payments\CreateOrder;
use App\Actions\Payments\MarkOrderPaid;
use App\Enums\AccessType;
use App\Enums\BuildStatus;
use App\Enums\Currency;
use App\Models\Build;
use App\Models\Course;
use App\Models\CourseItem;
use App\Models\Entitlement;
use App\Models\Order;
use App\Models\Price;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

it('limits paid steps to free previews without an entitlement', function () {
    $build = Build::factory()->published()->paid()->withSteps(2)->create();
    $build->steps()->first()->forceFill(['is_free_preview' => true])->save();
    $build->load('steps');

    $user = User::factory()->create();

    expect($build->accessibleStepsFor($user)->pluck('id')->all())
        ->toBe([$build->steps->first()->id]);

    Entitlement::factory()->for($user)->create([
        'sellable_type' => Build::class,
        'sellable_id' => $build->id,
    ]);

    expect($build->accessibleStepsFor($user)->pluck('id')->all())
        ->toBe($build->steps->pluck('id')->all());
});

it('blocks the player for a paid build with no preview', function () {
    $build = Build::factory()->published()->paid()->withSteps(1)->create();

    $this->actingAs(User::factory()->create())
        ->get(route('learn.show', $build))
        ->assertForbidden();
});

it('grants same-owner container items but not foreign publishers', function () {
    $mentor = User::factory()->mentor()->create();
    $otherMentor = User::factory()->mentor()->create();
    $buyer = User::factory()->create();

    $course = Course::factory()->for($mentor, 'owner')->published()->create([
        'access' => AccessType::Paid,
    ]);
    Price::query()->create([
        'sellable_type' => Course::class,
        'sellable_id' => $course->id,
        'currency' => Currency::Ngn,
        'amount_minor' => 2000000,
    ]);

    $ownedBuild = Build::factory()->for($mentor, 'owner')->published()->create();
    $foreignBuild = Build::factory()->for($otherMentor, 'owner')->published()->create();

    CourseItem::factory()->create(['course_id' => $course->id, 'build_id' => $ownedBuild->id, 'position' => 1]);
    CourseItem::factory()->create(['course_id' => $course->id, 'build_id' => $foreignBuild->id, 'position' => 2]);

    $order = app(CreateOrder::class)->handle($buyer, [$course], Currency::Ngn);
    app(MarkOrderPaid::class)->handle($order);

    expect($buyer->hasEntitlement($course))->toBeTrue()
        ->and($buyer->hasEntitlement($ownedBuild))->toBeTrue()
        ->and($buyer->hasEntitlement($foreignBuild))->toBeFalse()
        ->and(Entitlement::query()->where('user_id', $buyer->id)->count())->toBe(2);
});

it('is idempotent when an order is marked paid twice', function () {
    $mentor = User::factory()->mentor()->create();
    $buyer = User::factory()->create();
    $build = Build::factory()->for($mentor, 'owner')->published()->paid()->create();

    $order = app(CreateOrder::class)->handle($buyer, [$build], Currency::Ngn);
    app(MarkOrderPaid::class)->handle($order);
    app(MarkOrderPaid::class)->handle($order->fresh());

    expect(Entitlement::query()->where('user_id', $buyer->id)->count())->toBe(1)
        ->and($order->fresh()->status->value)->toBe('paid');
});

it('enforces order and entitlement policy gates', function () {
    $order = Order::factory()->create();
    $other = User::factory()->create();

    expect(Gate::forUser($order->user)->allows('view', $order))->toBeTrue()
        ->and(Gate::forUser($other)->allows('view', $order))->toBeFalse();
});

it('keeps access after paid content is unpublished', function () {
    $mentor = User::factory()->mentor()->create();
    $buyer = User::factory()->create();
    $build = Build::factory()->for($mentor, 'owner')->published()->paid()->withSteps(1)->create();

    $order = app(CreateOrder::class)->handle($buyer, [$build], Currency::Ngn);
    app(MarkOrderPaid::class)->handle($order);

    $build->forceFill([
        'status' => BuildStatus::Unpublished,
    ])->save();

    $this->actingAs($buyer)
        ->get(route('learn.show', $build))
        ->assertOk();
});

it('lists purchased content on the learning home', function () {
    $mentor = User::factory()->mentor()->create();
    $buyer = User::factory()->create();
    $build = Build::factory()->for($mentor, 'owner')->published()->paid()->create([
        'title' => 'Owned Portfolio Build',
    ]);

    $order = app(CreateOrder::class)->handle($buyer, [$build], Currency::Ngn);
    app(MarkOrderPaid::class)->handle($order);

    $this->actingAs($buyer)
        ->get(route('me'))
        ->assertOk()
        ->assertSee('Purchased')
        ->assertSee('Owned Portfolio Build');
});
