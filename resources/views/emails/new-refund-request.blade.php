@php
    $teal='#14b8a6'; $tealDp='#0f766e'; $ink='#0f1c20'; $slate='#475569'; $muted='#94a3b8'; $mint='#f0fdfa'; $line='#e2e8f0'; $amber='#b45309'; $amberBg='#fffbeb'; $amberB='#fde68a';
    $sans="'Segoe UI', Helvetica, Arial, sans-serif";
@endphp

<x-mail.layout
    :preheader="$d['guest'].' asked for a refund of '.$d['amount_text'].' on booking #'.$d['booking_number'].'.'"
    heading="New refund request"
    :intro="'<strong>'.e($d['guest']).'</strong> has asked for a refund. It is waiting for your review in the admin panel.'"
    icon="&#8617;"
    :reference="$d['refund_number']"
    refLabel="Refund"
    :message="$message ?? null"
    footerNote="You are receiving this because you are an Oystay administrator.">

    {{-- Amount --}}
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:{{ $amberBg }}; border:1px solid {{ $amberB }}; border-radius:12px; margin-top:6px;">
        <tr><td align="center" style="padding:16px 18px;">
            <div style="font-family:{{ $sans }}; color:{{ $amber }}; font-size:11px; letter-spacing:1px; text-transform:uppercase; font-weight:700;">Refund requested</div>
            <div style="font-family:{{ $sans }}; color:{{ $ink }}; font-size:26px; font-weight:700; margin-top:4px;">{{ $d['amount_text'] }}</div>
            @if (!empty($d['fee_text']))
            <div style="font-family:{{ $sans }}; color:{{ $slate }}; font-size:12.5px; margin-top:4px;">Paid {{ $d['paid_text'] }} &middot; cancellation fee {{ $d['fee_text'] }}</div>
            @endif
        </td></tr>
    </table>

    {{-- Booking details --}}
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border:1px solid {{ $line }}; border-radius:12px; margin-top:14px;">
        <tr><td style="padding:16px 18px;">
            <div style="font-family:{{ $sans }}; color:{{ $tealDp }}; font-size:16px; font-weight:700;">{{ $d['hotel'] }}</div>
            @if (!empty($d['room']))<div style="font-family:{{ $sans }}; color:{{ $ink }}; font-size:14px; margin-top:4px;">{{ $d['room'] }}</div>@endif
            <div style="font-family:{{ $sans }}; color:{{ $slate }}; font-size:13px; margin-top:8px;">
                @if(!empty($d['dates'])){{ $d['dates'] }} &middot; @endif booking #{{ $d['booking_number'] }}
            </div>
            <div style="font-family:{{ $sans }}; color:{{ $slate }}; font-size:13px; margin-top:6px;">Guest: {{ $d['guest'] }}</div>
            @if (!empty($d['requested_at']))
            <div style="font-family:{{ $sans }}; color:{{ $muted }}; font-size:12px; margin-top:6px;">Requested {{ $d['requested_at'] }}</div>
            @endif
        </td></tr>
    </table>

    @if (!empty($d['reason']) || !empty($d['reason_details']))
    {{-- Guest's reason --}}
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border:1px solid {{ $line }}; border-radius:12px; margin-top:14px;">
        <tr><td style="padding:14px 18px;">
            <div style="font-family:{{ $sans }}; color:{{ $muted }}; font-size:11px; letter-spacing:1px; text-transform:uppercase;">Reason given</div>
            @if (!empty($d['reason']))<div style="font-family:{{ $sans }}; color:{{ $ink }}; font-size:14px; font-weight:600; margin-top:5px;">{{ $d['reason'] }}</div>@endif
            @if (!empty($d['reason_details']))<div style="font-family:{{ $sans }}; color:{{ $slate }}; font-size:13.5px; line-height:21px; margin-top:5px;">{{ $d['reason_details'] }}</div>@endif
        </td></tr>
    </table>
    @endif

    {{-- CTA --}}
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"><tr>
        <td align="center" style="padding:20px 0 6px;">
            <table role="presentation" cellpadding="0" cellspacing="0" border="0"><tr>
                <td align="center" style="background-color:{{ $teal }}; background-image:linear-gradient(135deg, {{ $tealDp }} 0%, {{ $teal }} 100%); border-radius:12px;">
                    <a href="{{ $d['cta_url'] }}" style="display:inline-block; padding:14px 36px; font-family:{{ $sans }}; font-size:15px; font-weight:700; color:#ffffff; text-decoration:none; border-radius:12px;">Review this refund</a>
                </td>
            </tr></table>
        </td>
    </tr></table>

</x-mail.layout>
