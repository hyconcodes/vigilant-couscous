<?php

use App\Jobs\DownloadAvatar;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

function pngBytes(): string
{
    $image = imagecreatetruecolor(20, 20);
    imagefill($image, 0, 0, imagecolorallocate($image, 75, 63, 224));
    ob_start();
    imagepng($image);
    $bytes = ob_get_clean();
    imagedestroy($image);

    return (string) $bytes;
}

beforeEach(function () {
    Storage::fake('public');
    Http::preventStrayRequests();
});

it('downloads and resizes a Google avatar into our own storage', function () {
    $user = User::factory()->create();
    $user->profile->forceFill(['avatar_path' => null, 'avatar_source' => null])->save();

    Http::fake([
        'https://lh3.googleusercontent.com/a/avatar.png' => Http::response(pngBytes(), 200, [
            'Content-Type' => 'image/png',
        ]),
    ]);

    (new DownloadAvatar($user->id, 'https://lh3.googleusercontent.com/a/avatar.png'))->handle();

    $profile = $user->fresh()->profile;

    expect($profile->avatar_source)->toBe('google')
        ->and($profile->avatar_path)->toBe('avatars/'.$user->id.'.webp')
        ->and(Storage::disk('public')->exists($profile->avatar_path))->toBeTrue()
        ->and($profile->avatarUrl())->not->toContain('googleusercontent.com');

    $image = imagecreatefromstring(Storage::disk('public')->get($profile->avatar_path));

    expect(imagesx($image))->toBe(256)
        ->and(imagesy($image))->toBe(256);

    imagedestroy($image);
});

it('rejects a private or disguised host', function () {
    $user = User::factory()->create();

    expect(fn () => (new DownloadAvatar($user->id, 'https://127.0.0.1.googleusercontent.com/a.png'))->handle())
        ->toThrow(RuntimeException::class)
        ->and(fn () => (new DownloadAvatar($user->id, 'https://googleusercontent.com.evil.test/a.png'))->handle())
        ->toThrow(RuntimeException::class);
});

it('rejects non Google hosts', function () {
    $user = User::factory()->create();

    expect(fn () => (new DownloadAvatar($user->id, 'https://example.com/avatar.png'))->handle())
        ->toThrow(RuntimeException::class);
});

it('rejects redirects to other hosts', function () {
    $user = User::factory()->create();

    Http::fake([
        'https://lh3.googleusercontent.com/a/avatar.png' => Http::response('', 302, [
            'Location' => 'https://example.com/avatar.png',
        ]),
    ]);

    expect(fn () => (new DownloadAvatar($user->id, 'https://lh3.googleusercontent.com/a/avatar.png'))->handle())
        ->toThrow(RuntimeException::class);
});

it('rejects non image content', function () {
    $user = User::factory()->create();

    Http::fake([
        'https://lh3.googleusercontent.com/a/avatar.png' => Http::response('not an image', 200, [
            'Content-Type' => 'text/plain',
        ]),
    ]);

    expect(fn () => (new DownloadAvatar($user->id, 'https://lh3.googleusercontent.com/a/avatar.png'))->handle())
        ->toThrow(RuntimeException::class);
});

it('does not overwrite a user uploaded avatar', function () {
    $user = User::factory()->create();
    $user->profile->forceFill(['avatar_path' => 'avatars/upload.webp', 'avatar_source' => 'upload'])->save();

    Http::fake();

    (new DownloadAvatar($user->id, 'https://lh3.googleusercontent.com/a/avatar.png'))->handle();

    expect($user->fresh()->profile->avatar_source)->toBe('upload')
        ->and($user->fresh()->profile->avatar_path)->toBe('avatars/upload.webp');
    Http::assertNothingSent();
});
