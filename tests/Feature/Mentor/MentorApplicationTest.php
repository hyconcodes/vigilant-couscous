<?php

use App\Actions\Mentor\ApproveMentorApplication;
use App\Actions\Mentor\RejectMentorApplication;
use App\Enums\MentorApplicationStatus;
use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\MentorApplication;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;

it('lets a learner submit an application', function () {
    $learner = User::factory()->create();

    $this->actingAs($learner);

    Livewire::test('pages::mentor.apply')
        ->set('pitch', 'I can teach the basics of HTML, CSS and JavaScript to absolute beginners.')
        ->set('expertise', 'Five years building production websites.')
        ->set('sampleLinks', ['https://example.com/work'])
        ->call('submit')
        ->assertHasNoErrors();

    $this->assertDatabaseHas('mentor_applications', [
        'user_id' => $learner->id,
        'status' => MentorApplicationStatus::Pending->value,
    ]);
});

it('blocks a second application while one is open', function () {
    $learner = User::factory()->create();

    MentorApplication::factory()->for($learner)->create();

    expect(Gate::forUser($learner)->allows('create', MentorApplication::class))->toBeFalse();
});

it('blocks mentors from applying', function () {
    $mentor = User::factory()->mentor()->create();

    expect(Gate::forUser($mentor)->allows('create', MentorApplication::class))->toBeFalse();
});

it('approves an application, grants the mentor role and logs it', function () {
    $superadmin = User::factory()->superadmin()->create();
    $learner = User::factory()->create();
    $application = MentorApplication::factory()->for($learner)->create();

    app(ApproveMentorApplication::class)->handle($application, $superadmin, 'Strong sample work.');

    expect($application->fresh()->status)->toBe(MentorApplicationStatus::Approved)
        ->and($learner->fresh()->role)->toBe(Role::Mentor)
        ->and(AuditLog::query()->where('action', 'mentor_application.approved')->count())->toBe(1);
});

it('rejects an application without changing the role and logs it', function () {
    $superadmin = User::factory()->superadmin()->create();
    $learner = User::factory()->create();
    $application = MentorApplication::factory()->for($learner)->create();

    app(RejectMentorApplication::class)->handle($application, $superadmin, 'More samples needed.');

    expect($application->fresh()->status)->toBe(MentorApplicationStatus::Rejected)
        ->and($learner->fresh()->role)->toBe(Role::Learner)
        ->and(AuditLog::query()->where('action', 'mentor_application.rejected')->count())->toBe(1);
});

it('only lets superadmins review applications', function () {
    $learner = User::factory()->create();
    $otherLearner = User::factory()->create();
    $application = MentorApplication::factory()->for($learner)->create();

    expect(Gate::forUser($otherLearner)->allows('review', $application))->toBeFalse();
});

it('shows the pending queue to a superadmin', function () {
    $admin = User::factory()->superadmin()->create();
    $learner = User::factory()->create(['name' => 'Amaka Obi']);
    MentorApplication::factory()->for($learner)->create();

    $this->actingAs($admin);

    Livewire::test('pages::admin.mentor-applications.index')
        ->assertSee('Amaka Obi')
        ->assertSee('Approve');
});

it('approves from the admin queue', function () {
    $admin = User::factory()->superadmin()->create();
    $learner = User::factory()->create();
    $application = MentorApplication::factory()->for($learner)->create();

    $this->actingAs($admin);

    Livewire::test('pages::admin.mentor-applications.index')
        ->call('approve', $application->id)
        ->assertHasNoErrors();

    expect($learner->fresh()->role)->toBe(Role::Mentor);
});
