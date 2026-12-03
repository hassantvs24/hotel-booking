@php
    $teal='#14b8a6'; $tealDp='#0f766e'; $ink='#0f1c20'; $slate='#475569'; $muted='#94a3b8'; $amber='#b45309'; $amberBg='#fffbeb'; $amberLn='#fde68a'; $line='#e2e8f0';
    $sans="'Segoe UI', Helvetica, Arial, sans-serif";
@endphp

<x-mail.layout
    :preheader="'Booking #'.$d['booking_number'].' was cancelled because payment did not arrive in time.'"
    heading="Your booking was cancelled"
    :intro="'Hi '.e($d['guest']).', we held your room while you paid, but the payment did not arrive in time, so the booking was cancelled and the room was released. No charge was made.'"
    icon="&#9203;"
    :reference="$d['booking_number']"
    refLabel="Booking"
    :message="$message ?? null"
    footerNote="If money did leave your account for this booking, reply to this email and we will look into it right away.">

    {{-- What was cancelled --}}
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border:1px solid {{ $line }}; border-radius:12px; margin-top:6px;">
        <tr><td style="padding:16px 18px;">
            @if (!empty($d['hotel']))<div style="font-family:{{ $sans }}; color:{{ $tealDp }}; font-size:16px; font-weight:700;">{{ $d['hotel'] }}</div>@endif
            <div style="font-family:{{ $sans }}; color:{{ $ink }}; font-size:14px; margin-top:4px;">{{ $d['room'] }}</div>
            @if (!empty($d['dates']))<div style="font-family:{{ $sans }}; color:{{ $slate }}; font-size:13px; margin-top:8px;">{{ $d['dates'] }}</div>@endif
        </td></tr>
    </table>

    {{-- Reassurance note --}}
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:{{ $amberBg }}; border:1px solid {{ $amberLn }}; border-radius:12px; margin-top:14px;">
        <tr><td style="padding:14px 16px; font-family:{{ $sans }}; color:{{ $amber }}; font-size:13.5px; line-height:21px;">
            Nothing was charged. The room is open again, so you are welcome to book it (or any other) whenever you are ready.
        </td></tr>
    </table>

    {{-- CTA --}}
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"><tr>
        <td align="center" style="padding:20px 0 6px;">
            <table role="presentation" cellpadding="0" cellspacing="0" border="0"><tr>
                <td align="center" style="background-color:{{ $teal }}; background-image:linear-gradient(135deg, {{ $tealDp }} 0%, {{ $teal }} 100%); border-radius:12px;">
                    <a href="{{ $d['rebook_url'] }}" style="display:inline-block; padding:14px 36px; font-family:{{ $sans }}; font-size:15px; font-weight:700; color:#ffffff; text-decoration:none; border-radius:12px;">Book again</a>
                </td>
            </tr></table>
        </td>
    </tr></table>

</x-mail.layout>
