@php
    $platform = app(\App\Support\PlatformSettings::class);
    $brand = $platform->name();
    $logo = $platform->appIconUrl(192);
    $contact = $platform->contactEmail() ?? 'hello@praxcamp.com';
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="x-apple-disable-message-reformatting">
    <title>{{ $title ?? $brand }}</title>
</head>
<body style="margin:0;padding:0;background:#f7f6f3;color:#171715;font-family:'Segoe UI',Roboto,Helvetica,Arial,sans-serif;-webkit-font-smoothing:antialiased;">
    <span style="display:none!important;visibility:hidden;opacity:0;color:transparent;height:0;width:0;overflow:hidden;">@yield('preheader')</span>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f7f6f3;padding:28px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#ffffff;border:1px solid #e6e3dd;border-radius:18px;overflow:hidden;">
                    <tr>
                        <td style="padding:24px 28px;border-bottom:1px solid #e6e3dd;background:#ffffff;">
                            <table role="presentation" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td style="padding-right:10px;">
                                        <img src="{{ $logo }}" width="34" height="34" alt="{{ $brand }}" style="display:block;border-radius:9px;">
                                    </td>
                                    <td style="font-size:18px;font-weight:800;letter-spacing:-0.3px;color:#171715;">
                                        {{ $brand }}
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <tr>
                        <td style="padding:32px 28px 36px;font-size:15px;line-height:1.65;color:#171715;">
                            @yield('content')
                        </td>
                    </tr>

                    <tr>
                        <td style="padding:20px 28px 26px;border-top:1px solid #e6e3dd;background:#f7f6f3;font-size:12px;line-height:1.6;color:#5c5953;">
                            <p style="margin:0 0 6px;">{{ $brand }} &middot; Start from zero. Learn by building</p>

                            @php($socialLinks = app(\App\Support\PlatformSettings::class)->socialLinks())

                            @if ($socialLinks !== [])
                                <p style="margin:0 0 6px;">
                                    @foreach ($socialLinks as $link)
                                        <a href="{{ $link['url'] }}" style="color:#c8190a;text-decoration:none;">{{ $link['label'] }}</a>@if (! $loop->last) &middot; @endif
                                    @endforeach
                                </p>
                            @endif

                            <p style="margin:0;">Questions? Reply to this email or contact <a href="mailto:{{ $contact }}" style="color:#c8190a;text-decoration:none;">{{ $contact }}</a>.</p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
