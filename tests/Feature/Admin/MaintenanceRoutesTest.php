<?php

use App\Enums\Role;
use App\Models\User;

it('no longer exposes the maintenance helpers publicly', function (string $path) {
    $this->get($path)->assertNotFound();
})->with([
    '/run-migrate',
    '/run-migrate-status',
    '/run-optimize-clear',
]);

it('redirects guests from the admin maintenance helpers', function (string $route) {
    $this->get(route($route))->assertRedirect(route('login'));
})->with([
    'admin.run-migrate',
    'admin.migrate-status',
    'admin.optimize-clear',
]);

it('forbids learners from the admin maintenance helpers', function (string $route) {
    $learner = User::factory()->create(['role' => Role::Learner]);

    $this->actingAs($learner)
        ->get(route($route))
        ->assertForbidden();
})->with([
    'admin.run-migrate',
    'admin.migrate-status',
    'admin.optimize-clear',
]);

it('lets a superadmin run the maintenance helpers', function (string $route) {
    $admin = User::factory()->superadmin()->create();

    $this->actingAs($admin)
        ->get(route($route))
        ->assertOk()
        ->assertSee('<pre>', false);
})->with([
    'admin.run-migrate',
    'admin.migrate-status',
    'admin.optimize-clear',
]);
