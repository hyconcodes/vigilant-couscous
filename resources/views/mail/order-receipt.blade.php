@extends('mail.layout', ['title' => 'Your Praxcamp receipt', 'preheader' => 'Thanks for your purchase.'])

@section('content')
    <h1 style="margin:0 0 12px;font-size:26px;line-height:1.2;letter-spacing:-0.4px;color:#171715;">Thanks for your purchase</h1>
    <p style="margin:0 0 16px;color:#3f3d38;">Order #{{ $order->id }} &middot; {{ $order->formattedTotal() }}</p>

    @if ($order->plan)
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 18px;border:1px solid #e6e3dd;border-radius:14px;background:#f7f6f3;">
            <tr>
                <td style="padding:16px 18px;">
                    <p style="margin:0 0 4px;font-size:12px;font-weight:700;letter-spacing:1.2px;text-transform:uppercase;color:#5c5953;">Your pass</p>
                    <p style="margin:0;font-size:17px;font-weight:700;color:#171715;">{{ $order->plan->name }} &middot; {{ $order->plan->durationLabel() }}</p>
                </td>
            </tr>
        </table>
        <p style="margin:0;color:#3f3d38;">Your pass is active in Billing.</p>
    @else
        <p style="margin:0;color:#3f3d38;">Your pass is being prepared. Open Billing to check the status.</p>
    @endif
@endsection
