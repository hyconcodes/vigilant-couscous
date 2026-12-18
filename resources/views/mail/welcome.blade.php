@extends('mail.layout', ['title' => 'Welcome to '.app(\App\Support\PlatformSettings::class)->name(), 'preheader' => 'Your email is verified. Meet Beth and start your first Build.'])

@section('content')
    <p style="margin:0 0 8px;font-size:11px;font-weight:800;letter-spacing:1.4px;text-transform:uppercase;color:#c8190a;">You are in</p>
    <h1 style="margin:0 0 12px;font-size:28px;line-height:1.2;letter-spacing:-0.5px;color:#171715;">Welcome to {{ app(\App\Support\PlatformSettings::class)->name() }}, {{ $user->name ?: 'there' }}.</h1>
    <p style="margin:0 0 18px;color:#3f3d38;">Your email is verified. You can now open Explore, pick a Path and start your first Build.</p>

    @if ($goal)
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 20px;">
            <tr>
                <td style="border-left:4px solid #e51f0c;background:#f7f6f3;border-radius:0 12px 12px 0;padding:14px 16px;color:#3f3d38;">
                    <span style="display:block;font-size:11px;font-weight:800;letter-spacing:1.2px;text-transform:uppercase;color:#5c5953;">You told us</span>
                    <span style="display:block;margin-top:4px;font-size:15px;font-weight:600;color:#171715;">{{ $goal }}</span>
                </td>
            </tr>
        </table>
    @endif

    <p style="margin:0 0 10px;color:#3f3d38;">One more thing: you are not learning alone.</p>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 22px;border:1px solid #e6e3dd;border-radius:16px;background:#ffffff;">
        <tr>
            <td style="padding:20px;">
                <table role="presentation" cellpadding="0" cellspacing="0">
                    <tr>
                        <td style="padding-right:12px;vertical-align:top;">
                            <div style="width:44px;height:44px;border-radius:14px;background:#e51f0c;color:#ffffff;font-size:20px;font-weight:800;text-align:center;line-height:44px;">B</div>
                        </td>
                        <td style="vertical-align:top;">
                            <p style="margin:0 0 2px;font-size:11px;font-weight:800;letter-spacing:1.2px;text-transform:uppercase;color:#c8190a;">Meet Beth</p>
                            <p style="margin:0 0 6px;font-size:18px;font-weight:700;color:#171715;">Your learning companion</p>
                            <p style="margin:0;font-size:14px;line-height:1.6;color:#3f3d38;">
                                Highlight any sentence, command or code snippet inside a Step and ask Beth to explain it, break it down, or give you the next small step. She knows the Build you are on and keeps your saved chats so you can pick up where you left off.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <table role="presentation" cellpadding="0" cellspacing="0" style="margin:0 0 16px;">
        <tr>
            <td style="border-radius:12px;background:#e51f0c;">
                <a href="{{ $exploreUrl }}" style="display:inline-block;padding:14px 22px;font-size:15px;font-weight:700;color:#ffffff;text-decoration:none;border-radius:12px;">Open Explore</a>
            </td>
        </tr>
    </table>

    @if ($zeroPathUrl)
        <p style="margin:0;font-size:13px;color:#5c5953;">
            New to all of this? <a href="{{ $zeroPathUrl }}" style="color:#c8190a;font-weight:600;text-decoration:none;">Start with the Zero Path</a>.
        </p>
    @endif
@endsection
