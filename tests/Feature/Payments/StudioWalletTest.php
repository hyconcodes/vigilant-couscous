<?php

use App\Enums\Currency;
use App\Enums\LedgerEntryStatus;
use App\Enums\SettingKey;
use App\Enums\WalletEntryType;
use App\Models\PayoutAccount;
use App\Models\Setting;
use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletLedgerEntry;
use App\Models\WithdrawalRequest;
use Livewire\Livewire;

it('saves encrypted payout details from the studio wallet', function () {
    $mentor = User::factory()->mentor()->create();
    $this->actingAs($mentor);

    Livewire::test('pages::studio.wallet')
        ->set('bankName', 'Zenith Bank')
        ->set('bankCode', '057')
        ->set('accountNumber', '1234567890')
        ->set('accountName', 'Ada Okafor')
        ->call('savePayoutAccount')
        ->assertHasNoErrors();

    $account = PayoutAccount::query()->where('user_id', $mentor->id)->firstOrFail();

    expect($account->bank_name)->toBe('Zenith Bank')
        ->and($account->account_number)->toBe('1234567890')
        ->and($account->maskedAccountNumber())->toBe('•••• 7890');
});

it('requests a withdrawal from the studio wallet', function () {
    $mentor = User::factory()->mentor()->create();
    Setting::set(SettingKey::MinWithdrawalNgn, 100000);
    PayoutAccount::factory()->for($mentor)->create();

    $wallet = Wallet::factory()->for($mentor)->create(['currency' => Currency::Ngn]);
    WalletLedgerEntry::factory()->for($wallet)->available()->create(['amount_minor' => 500000]);

    $this->actingAs($mentor);

    Livewire::test('pages::studio.wallet')
        ->set('withdrawAmounts.NGN', '2,000')
        ->call('requestWithdrawal', 'NGN')
        ->assertHasNoErrors();

    expect(WithdrawalRequest::query()->where('user_id', $mentor->id)->count())->toBe(1)
        ->and($wallet->fresh()->availableMinor())->toBe(300000);
});

it('approves and marks a withdrawal paid from admin', function () {
    $admin = User::factory()->superadmin()->create();
    $withdrawal = WithdrawalRequest::factory()->create();
    $this->actingAs($admin);

    Livewire::test('pages::admin.withdrawals.index')
        ->call('approve', $withdrawal->id)
        ->assertHasNoErrors()
        ->set('references.'.$withdrawal->id, 'TRX-123')
        ->call('markPaid', $withdrawal->id)
        ->assertHasNoErrors();

    expect($withdrawal->fresh()->status->value)->toBe('paid')
        ->and($withdrawal->fresh()->payout_reference)->toBe('TRX-123');
});

it('rejects a withdrawal from admin and credits the wallet back', function () {
    $admin = User::factory()->superadmin()->create();
    $mentor = User::factory()->mentor()->create();
    $wallet = Wallet::factory()->for($mentor)->create(['currency' => Currency::Ngn]);
    WalletLedgerEntry::factory()->for($wallet)->available()->create(['amount_minor' => 500000]);

    $withdrawal = WithdrawalRequest::factory()->for($mentor)->create(['amount_minor' => 200000]);
    WalletLedgerEntry::factory()->for($wallet)->create([
        'type' => WalletEntryType::WithdrawalDebit,
        'amount_minor' => -200000,
        'status' => LedgerEntryStatus::Available,
        'withdrawal_request_id' => $withdrawal->id,
    ]);

    $this->actingAs($admin);

    Livewire::test('pages::admin.withdrawals.index')
        ->call('reject', $withdrawal->id)
        ->assertHasNoErrors();

    expect($withdrawal->fresh()->status->value)->toBe('rejected')
        ->and($wallet->fresh()->availableMinor())->toBe(500000);
});
