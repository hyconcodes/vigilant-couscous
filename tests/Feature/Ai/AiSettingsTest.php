<?php

use App\Enums\SettingKey;
use App\Models\AuditLog;
use App\Models\Setting;
use App\Models\User;
use App\Support\PlatformSettings;
use Illuminate\Support\Facades\Crypt;
use Livewire\Livewire;

it('falls back to env AI settings when nothing is stored', function () {
    config([
        'ai.default' => 'env-provider',
        'ai.model' => 'env-model',
        'ai.providers.openai-compatible.url' => 'https://env.example.com/v1',
        'ai.providers.openai-compatible.key' => 'env-key',
    ]);

    $settings = app(PlatformSettings::class);

    expect($settings->aiProvider())->toBe('env-provider')
        ->and($settings->aiModel())->toBe('env-model')
        ->and($settings->aiBaseUrl())->toBe('https://env.example.com/v1')
        ->and($settings->aiApiKey())->toBe('env-key');

    $settings->applyAiConfig();

    expect(config('ai.default'))->toBe('env-provider')
        ->and(config('ai.model'))->toBe('env-model')
        ->and(config('ai.providers.openai-compatible.url'))->toBe('https://env.example.com/v1')
        ->and(config('ai.providers.openai-compatible.key'))->toBe('env-key');
});

it('uses database AI settings before env and decrypts the key', function () {
    config([
        'ai.default' => 'env-provider',
        'ai.model' => 'env-model',
        'ai.providers.openai-compatible.url' => 'https://env.example.com/v1',
        'ai.providers.openai-compatible.key' => 'env-key',
    ]);

    Setting::set(SettingKey::AiProvider, 'openai-compatible');
    Setting::set(SettingKey::AiModel, 'db-model');
    Setting::set(SettingKey::AiBaseUrl, 'https://db.example.com/v1');
    Setting::set(SettingKey::AiApiKey, Crypt::encryptString('db-key'));

    $settings = app(PlatformSettings::class);

    expect($settings->aiProvider())->toBe('openai-compatible')
        ->and($settings->aiModel())->toBe('db-model')
        ->and($settings->aiBaseUrl())->toBe('https://db.example.com/v1')
        ->and($settings->aiApiKey())->toBe('db-key');

    $settings->applyAiConfig();

    expect(config('ai.default'))->toBe('openai-compatible')
        ->and(config('ai.model'))->toBe('db-model')
        ->and(config('ai.providers.openai-compatible.url'))->toBe('https://db.example.com/v1')
        ->and(config('ai.providers.openai-compatible.key'))->toBe('db-key');
});

it('saves AI settings encrypted and redacts the audit entry', function () {
    $admin = User::factory()->superadmin()->create();
    $this->actingAs($admin);

    Livewire::test('pages::admin.settings.index')
        ->set('aiProvider', 'openai-compatible')
        ->set('aiModel', 'db-model')
        ->set('aiBaseUrl', 'https://db.example.com/v1')
        ->set('aiApiKey', 'super-secret-key')
        ->call('save')
        ->assertHasNoErrors();

    expect(Setting::get(SettingKey::AiProvider))->toBe('openai-compatible')
        ->and(Setting::get(SettingKey::AiModel))->toBe('db-model')
        ->and(Setting::get(SettingKey::AiBaseUrl))->toBe('https://db.example.com/v1');

    $storedKey = Setting::get(SettingKey::AiApiKey);

    expect($storedKey)->not->toBe('super-secret-key')
        ->and(Crypt::decryptString($storedKey))->toBe('super-secret-key');

    $audit = AuditLog::query()->where('action', 'settings.updated')->latest('id')->first();

    expect(json_encode($audit?->meta))->not->toContain('super-secret-key');
});

it('clears the stored AI key so the env key is used again', function () {
    $admin = User::factory()->superadmin()->create();
    $this->actingAs($admin);

    Setting::set(SettingKey::AiApiKey, Crypt::encryptString('old-key'));

    Livewire::test('pages::admin.settings.index')
        ->assertSet('hasAiApiKey', true)
        ->call('clearAiApiKey')
        ->assertHasNoErrors()
        ->assertSet('hasAiApiKey', false);

    expect(Setting::get(SettingKey::AiApiKey))->toBeNull();
});
