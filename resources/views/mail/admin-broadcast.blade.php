@extends('mail.layout', ['title' => $campaign->subject, 'preheader' => \Illuminate\Support\Str::limit(strip_tags($bodyHtml), 140)])

@section('content')
    <p style="margin:0 0 8px;font-size:11px;font-weight:800;letter-spacing:1.4px;text-transform:uppercase;color:#c8190a;">From {{ app(\App\Support\PlatformSettings::class)->name() }}</p>
    <h1 style="margin:0 0 18px;font-size:26px;line-height:1.25;letter-spacing:-0.4px;color:#171715;">{{ $campaign->subject }}</h1>

    <div style="font-size:15px;line-height:1.65;color:#171715;">
        {!! $bodyHtml !!}
    </div>

    <p style="margin:28px 0 0;padding-top:16px;border-top:1px solid #e6e3dd;font-size:12px;line-height:1.6;color:#5c5953;">
        You are receiving this because you subscribed to learning tips or have a {{ app(\App\Support\PlatformSettings::class)->name() }} account.
        If you no longer want these updates, reply to this email and we will remove you.
    </p>
@endsection
