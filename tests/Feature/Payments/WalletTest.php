<?php

use App\Actions\Payments\CreateOrder;
use App\Actions\Payments\MarkOrderPaid;
use App\Actions\Payments\RejectWithdrawal;
use App\Actions\Payments\ReleaseWalletEarnings;
use App\Actions\Payments\RequestWithdrawal;
use App\Enums\Currency;
use App\Enums\SettingKey;
use App\Enums\WalletEntryType;
use App\Models\Build;
use App\Models\PayoutAccount;
use App\Models\Setting;
use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletLedgerEntry;
use App\Models\WithdrawalRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

it('credits a publisher wallet when an order is paid', function () {
    $mentor = User::factory()->mentor()->create();
    $buyer = User::factory()->create();
    $build = Build::factory()->for($mentor, 'owner')->published()->paid(1250000)->create();

    $order = app(CreateOrder::class)->handle($buyer, [$build], Currency::Ngn);
    app(MarkOrderPaid::class)->handle($order);

    $wallet = Wallet::query()->where('user_id', $mentor->id)->where('currency', Currency::Ngn)->firstOrFail();

    expect($wallet->availableMinor())->toBe(1062500)
        ->and($wallet->pendingMinor())->toBe(0);
});

it('holds earnings until the release window passes', function () {
    Setting::set(SettingKey::HoldDays, 7);

    $mentor = User::factory()->mentor()->create();
    $buyer = User::factory()->create();
    $build = Build::factory()->for($mentor, 'owner')->published()->paid(1250000)->create();

    $order = app(CreateOrder::class)->handle($buyer, [$build], Currency::Ngn);
    app(MarkOrderPaid::class)->handle($order);

    $wallet = Wallet::query()->where('user_id', $mentor->id)->firstOrFail();

    expect($wallet->pendingMinor())->toBe(1062500)
        ->and($wallet->availableMinor())->toBe(0);

    $this->travel(8)->days();
    app(ReleaseWalletEarnings::class)->handle();

    expect($wallet->fresh()->availableMinor())->toBe(1062500)
        ->and($wallet->fresh()->pendingMinor())->toBe(0)
        ->and(WalletLedgerEntry::query()->where('wallet_id', $wallet->id)->where('type', WalletEntryType::Release->value)->count())->toBe(1);
});

it('validates withdrawal minimums, balance and payout account', function () {
    $mentor = User::factory()->mentor()->create();
    Setting::set(SettingKey::MinWithdrawalNgn, 100000);
    Setting::set(SettingKey::MinWithdrawalUsd, 1000);

    $wallet = Wallet::factory()->for($mentor)->create(['currency' => Currency::Ngn]);
    WalletLedgerEntry::factory()->for($wallet)->available()->create(['amount_minor' => 500000]);

    expect(fn () => app(RequestWithdrawal::class)->handle($mentor, Currency::Ngn, 200000))
        ->toThrow(ValidationException::class);

    PayoutAccount::factory()->for($mentor)->create();

    expect(fn () => app(RequestWithdrawal::class)->handle($mentor, Currency::Ngn, 50000))
        ->toThrow(ValidationException::class);

    expect(fn () => app(RequestWithdrawal::class)->handle($mentor, Currency::Ngn, 600000))
        ->toThrow(ValidationException::class);
});

it('reserves a withdrawal and returns it when rejected', function () {
    $mentor = User::factory()->mentor()->create();
    $admin = User::factory()->superadmin()->create();
    Setting::set(SettingKey::MinWithdrawalNgn, 100000);
    PayoutAccount::factory()->for($mentor)->create();

    $wallet = Wallet::factory()->for($mentor)->create(['currency' => Currency::Ngn]);
    WalletLedgerEntry::factory()->for($wallet)->available()->create(['amount_minor' => 500000]);

    $withdrawal = app(RequestWithdrawal::class)->handle($mentor, Currency::Ngn, 200000);

    expect($withdrawal->amount_minor)->toBe(200000)
        ->and($wallet->fresh()->availableMinor())->toBe(300000);

    app(RejectWithdrawal::class)->handle($admin, $withdrawal, 'Bank details did not match.');

    expect($wallet->fresh()->availableMinor())->toBe(500000)
        ->and($withdrawal->fresh()->status->value)->toBe('rejected');
});

it('enforces wallet and withdrawal policy gates', function () {
    $mentor = User::factory()->mentor()->create();
    $other = User::factory()->create();
    $admin = User::factory()->superadmin()->create();

    $wallet = Wallet::factory()->for($mentor)->create();
    $withdrawal = WithdrawalRequest::factory()->for($mentor)->create();

    expect(Gate::forUser($mentor)->allows('view', $wallet))->toBeTrue()
        ->and(Gate::forUser($other)->allows('view', $wallet))->toBeFalse()
        ->and(Gate::forUser($mentor)->allows('view', $withdrawal))->toBeTrue()
        ->and(Gate::forUser($other)->allows('review', $withdrawal))->toBeFalse()
        ->and(Gate::forUser($admin)->allows('review', $withdrawal))->toBeTrue();
});
