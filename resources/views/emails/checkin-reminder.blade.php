@php
    $teal='#14b8a6'; $tealDp='#0f766e'; $ink='#0f1c20'; $slate='#475569'; $muted='#94a3b8'; $mint='#f0fdfa'; $line='#e2e8f0';
    $sans="'Segoe UI', Helvetica, Arial, sans-serif";
@endphp

<x-mail.layout
    :preheader="'Your stay at '.$d['hotel'].' starts tomorrow.'"
    heading="Your stay is tomorrow"
    :intro="'Hi '.e($d['guest']).', we are getting everything ready for you at <strong>'.e($d['hotel']).'</strong>. Here are your details.'"
    icon="&#128197;"
    :reference="$d['booking_number']"
    refLabel="Booking"
    :message="$message ?? null"
    footerNote="Need anything before you arrive? You can message the hotel from My Messages on Oystay.">

    {{-- Stay details --}}
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border:1px solid {{ $line }}; border-radius:12px; margin-top:6px;">
        <tr><td style="padding:16px 18px;">
            <div style="font-family:{{ $sans }}; color:{{ $tealDp }}; font-size:16px; font-weight:700;">{{ $d['hotel'] }}</div>
            @if (!empty($d['room']))<div style="font-family:{{ $sans }}; color:{{ $ink }}; font-size:14px; margin-top:4px;">{{ $d['room'] }}</div>@endif
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-top:10px;">
                <tr>
                    <td style="font-family:{{ $sans }}; color:{{ $muted }}; font-size:12px; text-transform:uppercase; letter-spacing:1px; padding:3px 0;">Check-in</td>
                    <td align="right" style="font-family:{{ $sans }}; color:{{ $ink }}; font-size:14px; font-weight:600; padding:3px 0;">{{ $d['checkin'] }}</td>
                </tr>
                <tr>
                    <td style="font-family:{{ $sans }}; color:{{ $muted }}; font-size:12px; text-transform:uppercase; letter-spacing:1px; padding:3px 0;">Check-out</td>
                    <td align="right" style="font-family:{{ $sans }}; color:{{ $ink }}; font-size:14px; font-weight:600; padding:3px 0;">{{ $d['checkout'] }}</td>
                </tr>
                @if (!empty($d['nights']))
                <tr>
                    <td style="font-family:{{ $sans }}; color:{{ $muted }}; font-size:12px; text-transform:uppercase; letter-spacing:1px; padding:3px 0;">Nights</td>
                    <td align="right" style="font-family:{{ $sans }}; color:{{ $ink }}; font-size:14px; font-weight:600; padding:3px 0;">{{ $d['nights'] }}</td>
                </tr>
                @endif
                @if (!empty($d['guests']))
                <tr>
                    <td style="font-family:{{ $sans }}; color:{{ $muted }}; font-size:12px; text-transform:uppercase; letter-spacing:1px; padding:3px 0;">Guests</td>
                    <td align="right" style="font-family:{{ $sans }}; color:{{ $ink }}; font-size:14px; font-weight:600; padding:3px 0;">{{ $d['guests'] }}</td>
                </tr>
                @endif
            </table>
        </td></tr>
    </table>

    <p style="margin:16px 0 2px; font-family:{{ $sans }}; font-size:14px; line-height:22px; color:{{ $slate }}; text-align:center;">
        Have a lovely stay! &#127774;
    </p>

    {{-- CTA --}}
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"><tr>
        <td align="center" style="padding:18px 0 6px;">
            <table role="presentation" cellpadding="0" cellspacing="0" border="0"><tr>
                <td align="center" style="background-color:{{ $teal }}; background-image:linear-gradient(135deg, {{ $tealDp }} 0%, {{ $teal }} 100%); border-radius:12px;">
                    <a href="{{ $d['bookings_url'] }}" style="display:inline-block; padding:14px 34px; font-family:{{ $sans }}; font-size:15px; font-weight:700; color:#ffffff; text-decoration:none; border-radius:12px;">View booking</a>
                </td>
            </tr></table>
        </td>
    </tr></table>

</x-mail.layout>
