@php
    // Oystay palette — the same teals as the guest email and the website
    $teal   = '#14b8a6';
    $tealD  = '#0d9488';
    $tealDp = '#0f766e';
    $mint   = '#f0fdfa';
    $ink    = '#0f1c20';
    $slate  = '#475569';
    $muted  = '#94a3b8';
    $line   = '#e2e8f0';

    $money = fn ($n) => 'BDT ' . (abs($n - round($n)) < 0.005 ? number_format(round($n)) : number_format($n, 2));
    $sans  = "'Segoe UI', Helvetica, Arial, sans-serif";

    $lines     = $d['lines'] ?? [];
    $first     = $lines[0] ?? ['hotel' => 'your property', 'checkin_date' => '', 'checkout_date' => ''];
    $preheader = "{$d['guest_name']} booked {$first['hotel']} · {$first['checkin_date']} → {$first['checkout_date']}.";
@endphp
<!DOCTYPE html>
<html lang="en" xmlns="http://www.w3.org/1999/xhtml">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="x-apple-disable-message-reformatting">
    <meta name="color-scheme" content="light">
    <meta name="supported-color-schemes" content="light">
    <title>New booking — {{ $d['reference'] }}</title>
    @include('emails.partials.credit-style')
</head>
<body style="margin:0; padding:0; background-color:{{ $mint }}; -webkit-text-size-adjust:100%;">

{{-- Shown next to the subject in the inbox list, hidden in the message --}}
<div style="display:none; max-height:0; overflow:hidden; opacity:0; color:transparent; font-size:1px; line-height:1px;">
    {{ $preheader }}
</div>

<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:{{ $mint }};">
<tr><td align="center" style="padding:28px 12px;">

    <table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0" style="width:600px; max-width:100%; background:#ffffff; border-radius:16px; overflow:hidden; border:1px solid {{ $line }};">

        {{-- Header --}}
        <tr><td style="background-color:{{ $tealDp }}; background-image:linear-gradient(135deg, {{ $tealDp }} 0%, {{ $teal }} 100%); padding:26px 32px;">
            <div style="font-family:{{ $sans }}; color:#ffffff; font-size:13px; letter-spacing:.08em; text-transform:uppercase; opacity:.85;">{{ $d['app_name'] ?? 'Oystay' }}</div>
            <div style="font-family:{{ $sans }}; color:#ffffff; font-size:22px; font-weight:700; margin-top:6px;">You have a new booking 🎉</div>
        </td></tr>

        {{-- Intro --}}
        <tr><td style="padding:26px 32px 8px;">
            <p style="font-family:{{ $sans }}; color:{{ $ink }}; font-size:15px; line-height:1.6; margin:0;">
                Hi {{ $d['owner_name'] ?? 'Host' }},<br>
                <strong>{{ $d['guest_name'] }}</strong> just booked and paid for a stay at your property. The room is held for them — here are the details.
            </p>
        </td></tr>

        {{-- Booking lines --}}
        @foreach ($lines as $ln)
        <tr><td style="padding:14px 32px 0;">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border:1px solid {{ $line }}; border-radius:12px;">
                <tr><td style="padding:16px 18px;">
                    <div style="font-family:{{ $sans }}; color:{{ $tealDp }}; font-size:16px; font-weight:700;">{{ $ln['hotel'] }}</div>
                    <div style="font-family:{{ $sans }}; color:{{ $ink }}; font-size:14px; margin-top:4px;">{{ $ln['room'] }}@if (($ln['rooms'] ?? 1) > 1) · {{ $ln['rooms'] }} rooms @endif</div>
                    <div style="font-family:{{ $sans }}; color:{{ $slate }}; font-size:13px; margin-top:10px; line-height:1.8;">
                        <strong>Check-in:</strong> {{ $ln['checkin_date'] }} ({{ $ln['checkin_time'] }})<br>
                        <strong>Check-out:</strong> {{ $ln['checkout_date'] }} ({{ $ln['checkout_time'] }})<br>
                        <strong>Nights:</strong> {{ $ln['nights'] }} &middot; <strong>Guests:</strong> {{ $ln['adults'] }} adult{{ $ln['adults'] == 1 ? '' : 's' }}@if (($ln['children'] ?? 0) > 0), {{ $ln['children'] }} child{{ $ln['children'] == 1 ? '' : 'ren' }}@endif<br>
                        <strong>Booking #:</strong> {{ $ln['booking_number'] }}
                    </div>
                </td></tr>
            </table>
        </td></tr>
        @endforeach

        {{-- Amount — two real columns so it never breaks across email clients --}}
        <tr><td style="padding:16px 32px 4px;">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background:{{ $mint }}; border-radius:12px;">
                <tr>
                    <td align="left" style="padding:16px 18px; font-family:{{ $sans }}; color:{{ $slate }}; font-size:14px;">Guest paid</td>
                    <td align="right" style="padding:16px 18px; font-family:{{ $sans }}; color:{{ $ink }}; font-size:17px; font-weight:700; white-space:nowrap;">{{ $money($d['total'] ?? 0) }}</td>
                </tr>
            </table>
            <p style="font-family:{{ $sans }}; color:{{ $muted }}; font-size:12.5px; line-height:1.6; margin:12px 2px 0;">
                This is the total the guest paid. Your earnings (after Oystay's commission, VAT and service charge) appear in <strong>My Money</strong>, and are paid out after the stay.
            </p>
        </td></tr>

        {{-- Button --}}
        <tr><td align="center" style="padding:24px 32px 6px;">
            <table role="presentation" cellpadding="0" cellspacing="0" border="0"><tr>
                <td align="center" style="background-color:{{ $tealD }}; background-image:linear-gradient(135deg, {{ $tealDp }} 0%, {{ $teal }} 100%); border-radius:12px;">
                    <a href="{{ $d['panel_url'] ?? '#' }}" style="display:inline-block; padding:14px 34px; font-family:{{ $sans }}; font-size:15px; font-weight:700; color:#ffffff; text-decoration:none; border-radius:12px;">View in your panel</a>
                </td>
            </tr></table>
        </td></tr>

        {{-- Closing + copyright + Infinity Flame Soft credit (same footer as every Oystay email) --}}
        <tr>
            <td style="background-color:#ffffff; border-radius:0 0 16px 16px; padding:0;">
                <p align="center" style="margin:0; padding:20px 32px 8px; font-family:{{ $sans }}; font-size:14px; line-height:22px; color:{{ $slate }};">
                    Wishing your guest a lovely stay.<br>
                    <strong style="color:{{ $tealDp }};">The Oystay team</strong>
                </p>
                @include('emails.partials.card-footer', ['copyText' => '&copy; ' . date('Y') . ' Oystay &middot; Same room. Your price.'])
            </td>
        </tr>

    </table>

    {{-- Below-card note --}}
    <table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0" style="width:600px; max-width:100%;">
        <tr><td align="center" style="padding:20px 16px 8px;">
            <p style="margin:0; font-family:{{ $sans }}; font-size:12px; line-height:19px; color:{{ $muted }};">
                You are receiving this because a room at your property was booked on {{ $d['app_name'] ?? 'Oystay' }}.
            </p>
        </td></tr>
    </table>

</td></tr>
</table>

</body>
</html>
