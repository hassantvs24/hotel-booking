@php
    $teal   = '#14b8a6'; $tealDp = '#0f766e'; $ink = '#0f1c20';
    $slate  = '#475569'; $muted = '#94a3b8'; $mint = '#f0fdfa'; $line = '#e2e8f0'; $amber = '#b45309'; $amberBg = '#fffbeb';
    $sans   = "'Segoe UI', Helvetica, Arial, sans-serif";
    $money  = fn ($n) => 'BDT ' . (abs($n - round($n)) < 0.005 ? number_format(round($n)) : number_format($n, 2));

    $rows = array_values(array_filter([
        !empty($d['listed'])  ? ['Room price',  $money($d['listed']) . ' /night'] : null,
        !empty($d['offer'])   ? ['Guest offer', $money($d['offer'])  . ' /night'] : null,
        !empty($d['counter']) ? ['Counter price', $money($d['counter']) . ' /night'] : null,
        !empty($d['agreed'])  ? ['Agreed price', $money($d['agreed']) . ' /night'] : null,
    ]));
@endphp

<x-mail.layout
    :preheader="$d['message']"
    :heading="$d['heading']"
    :intro="$d['message']"
    :icon="$d['icon'] ?? ''"
    :message="$message ?? null"
    :footerNote="$d['is_guest']
        ? 'You are receiving this because you made an offer on Oystay.'
        : 'You are receiving this because a guest made an offer on your property.'">

    {{-- Offer / room details --}}
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border:1px solid {{ $line }}; border-radius:12px; margin-top:6px;">
        <tr><td style="padding:16px 18px;">
            @if (!empty($d['bid_label']))
            <div style="display:inline-block; background:{{ $mint }}; color:{{ $tealDp }}; font-family:{{ $sans }}; font-size:11px; font-weight:700; letter-spacing:.04em; text-transform:uppercase; padding:3px 10px; border-radius:20px; margin-bottom:8px;">{{ $d['bid_label'] }}</div><br>
            @endif
            <div style="font-family:{{ $sans }}; color:{{ $tealDp }}; font-size:16px; font-weight:700;">{{ $d['hotel'] }}</div>
            <div style="font-family:{{ $sans }}; color:{{ $ink }}; font-size:14px; margin-top:4px;">{{ $d['room'] }}</div>
            <div style="font-family:{{ $sans }}; color:{{ $slate }}; font-size:13px; margin-top:8px; line-height:1.7;">
                <strong>Dates:</strong> {{ $d['dates'] }}@if (!empty($d['nights'])) &middot; {{ $d['nights'] }} night{{ $d['nights'] == 1 ? '' : 's' }}@endif
            </div>

            @if (count($rows))
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-top:12px;">
                @foreach ($rows as $r)
                <tr>
                    <td style="padding:7px 0; border-top:1px solid {{ $line }}; font-family:{{ $sans }}; font-size:13px; color:{{ $slate }};">{{ $r[0] }}</td>
                    <td align="right" style="padding:7px 0; border-top:1px solid {{ $line }}; font-family:{{ $sans }}; font-size:13px; color:{{ $ink }}; font-weight:600; white-space:nowrap;">{{ $r[1] }}</td>
                </tr>
                @endforeach
            </table>
            @endif
        </td></tr>
    </table>

    {{-- Pay-now / deadline highlight --}}
    @if (!empty($d['highlight']))
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-top:14px; background:{{ $amberBg }}; border:1px solid #fde68a; border-radius:12px;">
        <tr><td style="padding:14px 18px; font-family:{{ $sans }}; color:{{ $amber }}; font-size:13.5px; line-height:1.6;">
            {!! $d['highlight'] !!}
        </td></tr>
    </table>
    @endif

    {{-- To-pay total --}}
    @if (!empty($d['pay_total']))
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-top:14px; background:{{ $mint }}; border-radius:12px;">
        <tr>
            <td align="left" style="padding:16px 18px; font-family:{{ $sans }}; color:{{ $slate }}; font-size:14px;">To pay now</td>
            <td align="right" style="padding:16px 18px; font-family:{{ $sans }}; color:{{ $ink }}; font-size:17px; font-weight:700; white-space:nowrap;">{{ $money($d['pay_total']) }}</td>
        </tr>
    </table>
    @endif

    {{-- CTA --}}
    @if (!empty($d['cta_url']))
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"><tr>
        <td align="center" style="padding:24px 0 6px;">
            <table role="presentation" cellpadding="0" cellspacing="0" border="0"><tr>
                <td align="center" style="background-color:{{ $teal }}; background-image:linear-gradient(135deg, {{ $tealDp }} 0%, {{ $teal }} 100%); border-radius:12px;">
                    <a href="{{ $d['cta_url'] }}" style="display:inline-block; padding:14px 34px; font-family:{{ $sans }}; font-size:15px; font-weight:700; color:#ffffff; text-decoration:none; border-radius:12px;">{{ $d['cta_text'] }}</a>
                </td>
            </tr></table>
        </td>
    </tr></table>
    @endif

</x-mail.layout>
