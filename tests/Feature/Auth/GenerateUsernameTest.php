<?php

use App\Actions\Auth\GenerateUsername;
use App\Models\User;

it('turns an email into a safe lowercase username', function (string $email, string $expected) {
    expect(app(GenerateUsername::class)->handle($email))->toBe($expected);
})->with([
    ['Tobi.Ade@example.com', 'tobi_ade'],
    ['tobi+newsletter@example.com', 'tobi'],
    ['tobi-ade@example.com', 'tobi_ade'],
    ['tobi!!!ade@example.com', 'tobiade'],
    ['a@example.com', 'a__'],
]);

it('does not use a reserved username', function (string $email) {
    $username = app(GenerateUsername::class)->handle($email);

    expect(GenerateUsername::isReserved($username))->toBeFalse();
})->with([
    'admin@example.com',
    'support@example.com',
    'studio@example.com',
    'praxcamp@example.com',
]);

it('adds a numeric suffix when the username is taken', function () {
    User::factory()->create(['username' => 'tobi_ade']);

    $username = app(GenerateUsername::class)->handle('tobi.ade@example.com');

    expect($username)->not->toBe('tobi_ade')
        ->and($username)->toMatch('/^tobi_ade\d{2,4}$/');
});

it('truncates long email local parts to twenty characters', function () {
    $username = app(GenerateUsername::class)->handle('this.is.a.very.long.email.address@example.com');

    expect(mb_strlen($username))->toBeLessThanOrEqual(20);
});
