<?php

use App\Enums\OtpPurpose;
use App\Mail\AdminBroadcastEmail;
use App\Mail\WelcomeToPraxcamp;
use App\Models\AdminEmail;
use App\Models\User;
use App\Support\PlatformSettings;

it('renders a branded six-digit OTP email with the code and logo', function () {
    $html = view('mail.otp', [
        'code' => '123456',
        'purpose' => OtpPurpose::EmailVerification,
        'expiresMinutes' => 10,
    ])->render();

    expect($html)
        ->toContain('123456')
        ->toContain(OtpPurpose::EmailVerification->label())
        ->toContain(app(PlatformSettings::class)->name())
        ->toContain('icon-192.png');
});

it('renders a welcome email that introduces Beth and the learner goal', function () {
    $user = User::factory()->create(['name' => 'Ada Okafor']);

    $html = (new WelcomeToPraxcamp($user, 'Learn CSS'))->render();

    expect($html)
        ->toContain('Ada Okafor')
        ->toContain('Learn CSS')
        ->toContain('Meet Beth')
        ->toContain('Open Explore');
});

it('renders an admin broadcast inside the branded layout', function () {
    $campaign = AdminEmail::factory()->create([
        'subject' => 'A small update',
        'body_markdown' => '**Hello** from the team.',
    ]);

    $html = (new AdminBroadcastEmail($campaign))->render();

    expect($html)
        ->toContain('A small update')
        ->toContain('<strong>Hello</strong>')
        ->toContain(app(PlatformSettings::class)->name());
});
