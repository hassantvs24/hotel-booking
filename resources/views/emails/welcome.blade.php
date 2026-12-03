@php
    $teal='#14b8a6'; $tealDp='#0f766e'; $ink='#0f1c20'; $slate='#475569'; $muted='#94a3b8'; $mint='#f0fdfa'; $mintB='#99f6e4'; $line='#e2e8f0';
    $sans="'Segoe UI', Helvetica, Arial, sans-serif";
    $points = [
        ['&#128176;', 'Name your price', 'Make an offer on a room and let the hotel accept or counter it.'],
        ['&#127976;', 'Book with confidence', 'Clear prices, instant confirmation, and refunds by the hotel\'s policy.'],
        ['&#128172;', 'Talk to the hotel', 'Message the property right from your bookings if you need anything.'],
    ];
@endphp

<x-mail.layout
    preheader="Welcome to Oystay — same room, your price."
    :heading="'Welcome, '.$d['guest'].'!'"
    intro="Your Oystay account is ready. Oystay lets you name your price on hotel rooms — here is what you can do."
    icon="&#128075;"
    :message="$message ?? null"
    footerNote="Happy travels! You can manage your account any time on Oystay.">

    {{-- Feature list --}}
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-top:6px;">
        @foreach ($points as [$ic, $title, $text])
        <tr>
            <td width="44" valign="top" style="padding:8px 0;">
                <table role="presentation" cellpadding="0" cellspacing="0" border="0"><tr>
                    <td align="center" width="34" height="34" style="width:34px; height:34px; background-color:{{ $mint }}; border:1px solid {{ $mintB }}; border-radius:17px; font-size:17px; line-height:34px;">{!! $ic !!}</td>
                </tr></table>
            </td>
            <td valign="top" style="padding:8px 0 8px 4px;">
                <div style="font-family:{{ $sans }}; color:{{ $ink }}; font-size:15px; font-weight:700;">{{ $title }}</div>
                <div style="font-family:{{ $sans }}; color:{{ $slate }}; font-size:13.5px; line-height:20px; margin-top:2px;">{{ $text }}</div>
            </td>
        </tr>
        @endforeach
    </table>

    {{-- CTA --}}
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"><tr>
        <td align="center" style="padding:20px 0 6px;">
            <table role="presentation" cellpadding="0" cellspacing="0" border="0"><tr>
                <td align="center" style="background-color:{{ $teal }}; background-image:linear-gradient(135deg, {{ $tealDp }} 0%, {{ $teal }} 100%); border-radius:12px;">
                    <a href="{{ $d['home_url'] }}" style="display:inline-block; padding:14px 38px; font-family:{{ $sans }}; font-size:15px; font-weight:700; color:#ffffff; text-decoration:none; border-radius:12px;">Find a room</a>
                </td>
            </tr></table>
        </td>
    </tr></table>

</x-mail.layout>
