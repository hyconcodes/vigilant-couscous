@extends('mail.layout', ['title' => 'New contact message', 'preheader' => 'A new message from '.$senderName])

@section('content')
    <h1 style="margin:0 0 12px;font-size:26px;line-height:1.2;letter-spacing:-0.4px;color:#171715;">New contact message</h1>
    <p style="margin:0 0 16px;color:#3f3d38;"><strong>From:</strong> {{ $senderName }} ({{ $senderEmail }})</p>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border:1px solid #e6e3dd;border-radius:14px;background:#f7f6f3;">
        <tr>
            <td style="padding:16px 18px;white-space:pre-wrap;color:#171715;">{{ $body }}</td>
        </tr>
    </table>
@endsection
