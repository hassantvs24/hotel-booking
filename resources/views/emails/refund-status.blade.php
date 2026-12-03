@php
    $teal='#14b8a6'; $tealDp='#0f766e'; $ink='#0f1c20'; $slate='#475569'; $muted='#94a3b8'; $line='#e2e8f0';
    $sans="'Segoe UI', Helvetica, Arial, sans-serif";
    // colour the status pill: paid = green, declined = red, approved = teal
    $key = $d['status_key'] ?? '';
    $pillBg = $key === 'rejected' ? '#fef2f2' : ($key === 'completed' ? '#ecfdf5' : '#f0fdfa');
    $pillLn = $key === 'rejected' ? '#fecaca' : ($key === 'completed' ? '#a7f3d0' : '#99f6e4');
    $pillTx = $key === 'rejected' ? '#b91c1c' : ($key === 'completed' ? '#047857' : $tealDp);
    $isAdmin = !empty($d['is_admin']);
    $who = $isAdmin ? ('the refund for ' . e($d['guest']) . ' at ') : 'a refund at ';
@endphp

<x-mail.layout
    :preheader="$d['status_label'].' for booking #'.$d['booking_number'].'.'"
    :heading="$d['status_label']"
    :intro="'This is an update on '.$who.'<strong>'.e($d['hotel']).'</strong>.'"
    icon="&#128181;"
    :reference="$d['booking_number']"
    refLabel="Booking"
    :message="$message ?? null"
    :footerNote="$isAdmin ? 'You are receiving this as an Oystay administrator.' : 'You are receiving this because you manage this property on Oystay.'">

    {{-- Status pill --}}
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-top:4px;">
        <tr><td align="center">
            <span style="display:inline-block; background-color:{{ $pillBg }}; border:1px solid {{ $pillLn }}; color:{{ $pillTx }}; font-family:{{ $sans }}; font-size:13px; font-weight:700; padding:7px 16px; border-radius:999px;">{{ $d['status_label'] }}</span>
        </td></tr>
    </table>

    {{-- Details --}}
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border:1px solid {{ $line }}; border-radius:12px; margin-top:14px;">
        <tr><td style="padding:16px 18px;">
            <div style="font-family:{{ $sans }}; color:{{ $tealDp }}; font-size:16px; font-weight:700;">{{ $d['hotel'] }}</div>
            @if (!empty($d['room']))<div style="font-family:{{ $sans }}; color:{{ $ink }}; font-size:14px; margin-top:4px;">{{ $d['room'] }}</div>@endif
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-top:10px;">
                <tr>
                    <td style="font-family:{{ $sans }}; color:{{ $muted }}; font-size:12px; text-transform:uppercase; letter-spacing:1px; padding:3px 0;">Guest</td>
                    <td align="right" style="font-family:{{ $sans }}; color:{{ $ink }}; font-size:14px; font-weight:600; padding:3px 0;">{{ $d['guest'] }}</td>
                </tr>
                @if (!empty($d['dates']))
                <tr>
                    <td style="font-family:{{ $sans }}; color:{{ $muted }}; font-size:12px; text-transform:uppercase; letter-spacing:1px; padding:3px 0;">Stay</td>
                    <td align="right" style="font-family:{{ $sans }}; color:{{ $ink }}; font-size:14px; font-weight:600; padding:3px 0;">{{ $d['dates'] }}</td>
                </tr>
                @endif
                @if (!empty($d['amount_text']))
                <tr>
                    <td style="font-family:{{ $sans }}; color:{{ $muted }}; font-size:12px; text-transform:uppercase; letter-spacing:1px; padding:6px 0 3px;">{{ $key === 'completed' ? 'Paid back to guest' : 'Refund amount' }}</td>
                    <td align="right" style="font-family:{{ $sans }}; color:{{ $pillTx }}; font-size:16px; font-weight:800; padding:6px 0 3px;">{{ $d['amount_text'] }}</td>
                </tr>
                @endif
                @if (!empty($d['refund_number']))
                <tr>
                    <td style="font-family:{{ $sans }}; color:{{ $muted }}; font-size:12px; text-transform:uppercase; letter-spacing:1px; padding:3px 0;">Refund</td>
                    <td align="right" style="font-family:{{ $sans }}; color:{{ $slate }}; font-size:13px; padding:3px 0;">#{{ $d['refund_number'] }}</td>
                </tr>
                @endif
            </table>
        </td></tr>
    </table>

    {{-- CTA --}}
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"><tr>
        <td align="center" style="padding:18px 0 6px;">
            <table role="presentation" cellpadding="0" cellspacing="0" border="0"><tr>
                <td align="center" style="background-color:{{ $teal }}; background-image:linear-gradient(135deg, {{ $tealDp }} 0%, {{ $teal }} 100%); border-radius:12px;">
                    <a href="{{ $d['dashboard_url'] }}" style="display:inline-block; padding:14px 34px; font-family:{{ $sans }}; font-size:15px; font-weight:700; color:#ffffff; text-decoration:none; border-radius:12px;">Open dashboard</a>
                </td>
            </tr></table>
        </td>
    </tr></table>

</x-mail.layout>
