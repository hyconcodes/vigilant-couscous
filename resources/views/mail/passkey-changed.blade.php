@extends('mail.layout', [
    'title' => $added ? 'A passkey was added' : 'A passkey was removed',
    'preheader' => $added ? 'A passkey was added to your Praxcamp account.' : 'A passkey was removed from your Praxcamp account.',
])

@section('content')
    <h1 style="margin:0 0 12px;font-size:26px;line-height:1.2;letter-spacing:-0.4px;color:#171715;">
        {{ $added ? 'A passkey was added' : 'A passkey was removed' }}
    </h1>

    <p style="margin:0 0 14px;color:#3f3d38;">
        Account: <strong>{{ $passkeyName }}</strong>
    </p>

    @if ($occurredAt)
        <p style="margin:0 0 6px;color:#3f3d38;">Time: {{ $occurredAt }}</p>
    @endif

    @if ($ip)
        <p style="margin:0 0 6px;color:#3f3d38;">IP address: {{ $ip }}</p>
    @endif

    @if ($device)
        <p style="margin:0 0 14px;color:#3f3d38;">Device: {{ $device }}</p>
    @endif

    <p style="margin:0 0 14px;color:#3f3d38;">
        @if ($added)
            A device can now sign in to your account with this passkey. If this was you, no action is needed.
        @else
            This passkey can no longer sign in to your account. If this was you, no action is needed.
        @endif
    </p>

    <p style="margin:0;color:#3f3d38;">
        If this was not you, open Settings then Security, remove any passkey you do not recognise, change your password
        and contact support.
    </p>
@endsection
