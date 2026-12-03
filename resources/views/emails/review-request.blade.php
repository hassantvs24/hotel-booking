@php
    $teal='#14b8a6'; $tealDp='#0f766e'; $ink='#0f1c20'; $slate='#475569'; $muted='#94a3b8'; $mint='#f0fdfa'; $line='#e2e8f0'; $amber='#f59e0b';
    $sans="'Segoe UI', Helvetica, Arial, sans-serif";
@endphp

<x-mail.layout
    :preheader="'Tell other guests about your stay at '.$d['hotel'].'.'"
    heading="How was your stay?"
    :intro="'Hi '.e($d['guest']).', we hope you enjoyed your time at <strong>'.e($d['hotel']).'</strong>. A quick review helps other travellers — and the hotel.'"
    icon="&#9733;"
    :message="$message ?? null"
    footerNote="You are receiving this because you recently stayed at a property booked on Oystay.">

    {{-- Stay details --}}
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border:1px solid {{ $line }}; border-radius:12px; margin-top:6px;">
        <tr><td style="padding:16px 18px;">
            <div style="font-family:{{ $sans }}; color:{{ $tealDp }}; font-size:16px; font-weight:700;">{{ $d['hotel'] }}</div>
            @if (!empty($d['room']))<div style="font-family:{{ $sans }}; color:{{ $ink }}; font-size:14px; margin-top:4px;">{{ $d['room'] }}</div>@endif
            <div style="font-family:{{ $sans }}; color:{{ $slate }}; font-size:13px; margin-top:8px;">
                @if(!empty($d['dates'])){{ $d['dates'] }}@endif @if(!empty($d['booking_number']))&middot; #{{ $d['booking_number'] }}@endif
            </div>
        </td></tr>
    </table>

    {{-- Stars prompt --}}
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-top:14px;">
        <tr><td align="center" style="padding:6px 0;">
            <span style="font-family:{{ $sans }}; font-size:30px; color:{{ $amber }}; letter-spacing:4px;">&#9733;&#9733;&#9733;&#9733;&#9733;</span>
            <div style="font-family:{{ $sans }}; color:{{ $muted }}; font-size:12.5px; margin-top:4px;">It only takes a minute.</div>
        </td></tr>
    </table>

    {{-- CTA --}}
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"><tr>
        <td align="center" style="padding:20px 0 6px;">
            <table role="presentation" cellpadding="0" cellspacing="0" border="0"><tr>
                <td align="center" style="background-color:{{ $teal }}; background-image:linear-gradient(135deg, {{ $tealDp }} 0%, {{ $teal }} 100%); border-radius:12px;">
                    <a href="{{ $d['review_url'] }}" style="display:inline-block; padding:14px 36px; font-family:{{ $sans }}; font-size:15px; font-weight:700; color:#ffffff; text-decoration:none; border-radius:12px;">Write a review</a>
                </td>
            </tr></table>
        </td>
    </tr></table>

</x-mail.layout>
