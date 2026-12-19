@extends('mail.layout', ['title' => 'New bug report', 'preheader' => $report->subject.' from '.($report->user?->name ?? 'a learner')])

@section('content')
    <h1 style="margin:0 0 12px;font-size:26px;line-height:1.2;letter-spacing:-0.4px;color:#171715;">New bug report</h1>

    <p style="margin:0 0 6px;color:#3f3d38;font-size:18px;font-weight:700;">{{ $report->subject }}</p>
    <p style="margin:0 0 18px;color:#5c5953;font-size:13px;">
        {{ $report->created_at?->timezone('Africa/Lagos')->format('j M Y, H:i') }} (Lagos time)
    </p>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border:1px solid #e6e3dd;border-radius:14px;background:#f7f6f3;margin-bottom:18px;">
        <tr>
            <td style="padding:14px 16px;color:#171715;font-size:14px;line-height:1.6;">
                <strong>From:</strong> {{ $report->user?->name ?? 'Deleted user' }}
                @if ($report->user)
                    ({{ '@'.$report->user->username }} · {{ $report->user->email }})
                @endif
                <br>
                @if ($report->page_url)
                    <strong>Page:</strong> <a href="{{ $report->page_url }}" style="color:#c8190a;">{{ $report->page_url }}</a><br>
                @endif
                @if ($report->user_agent)
                    <span style="color:#5c5953;font-size:12px;">{{ $report->user_agent }}</span>
                @endif
            </td>
        </tr>
    </table>

    <p style="margin:0 0 8px;color:#171715;font-weight:700;">What happened</p>
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border:1px solid #e6e3dd;border-radius:14px;background:#ffffff;margin-bottom:18px;">
        <tr>
            <td style="padding:14px 16px;color:#171715;font-size:14px;line-height:1.65;white-space:pre-wrap;">{{ $report->description }}</td>
        </tr>
    </table>

    @if ($report->error_output)
        <p style="margin:0 0 8px;color:#171715;font-weight:700;">Copied error or output</p>
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-radius:14px;background:#171715;">
            <tr>
                <td style="padding:14px 16px;color:#f4f2ee;font-family:Consolas,Monaco,monospace;font-size:12px;line-height:1.55;white-space:pre-wrap;">{{ $report->error_output }}</td>
            </tr>
        </table>
    @endif

    <p style="margin:22px 0 0;">
        <a href="{{ $adminUrl }}" style="display:inline-block;background:#e51f0c;color:#ffffff;text-decoration:none;font-weight:700;padding:12px 20px;border-radius:10px;">
            Open in admin
        </a>
    </p>
@endsection