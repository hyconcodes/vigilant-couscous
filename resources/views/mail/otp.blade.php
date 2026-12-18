@extends('mail.layout', ['title' => $purpose->subject(), 'preheader' => $purpose->intro()])

@section('content')
    <p style="margin:0 0 8px;font-size:11px;font-weight:800;letter-spacing:1.4px;text-transform:uppercase;color:#c8190a;">{{ $purpose->label() }}</p>
    <h1 style="margin:0 0 12px;font-size:26px;line-height:1.2;letter-spacing:-0.4px;color:#171715;">{{ $purpose->label() }}</h1>
    <p style="margin:0 0 22px;color:#3f3d38;">{{ $purpose->intro() }}</p>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 20px;">
        <tr>
            <td align="center" style="border:1px solid #ffdad5;background:#fff0ee;border-radius:14px;padding:22px 16px;">
                <div style="font-size:12px;font-weight:700;letter-spacing:1.2px;text-transform:uppercase;color:#c8190a;">Your 6-digit code</div>
                <div style="margin-top:10px;font-family:Consolas,Monaco,'Courier New',monospace;font-size:36px;line-height:1;font-weight:700;letter-spacing:10px;color:#171715;">{{ $code }}</div>
            </td>
        </tr>
    </table>

    <p style="margin:0 0 10px;color:#3f3d38;">This code expires in {{ $expiresMinutes }} minutes and can be used once.</p>
    <p style="margin:0;font-size:13px;color:#5c5953;">If you did not request this code, you can ignore this email. Your account is still safe.</p>
@endsection
