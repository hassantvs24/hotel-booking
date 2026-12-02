@props([
    'preheader' => '',
    'heading'   => '',
    'intro'     => '',
    'icon'      => '',          // a small emoji/char shown in the round badge above the heading
    'reference' => '',          // optional reference shown in a pill under the heading
    'refLabel'  => 'Reference',
    'footerNote'=> '',          // small grey line below the card
    'copyText'  => null,        // override the copyright wording inside the card footer
    'message'   => null,        // the mail message, forwarded so the footer can embed the Infinity logo inline
])
@php
    // Oystay palette — the one place the email colours live
    $teal   = '#14b8a6';
    $tealD  = '#0d9488';
    $tealDp = '#0f766e';
    $mint   = '#f0fdfa';
    $mintB  = '#99f6e4';
    $ink    = '#0f1c20';
    $slate  = '#475569';
    $muted  = '#94a3b8';
    $line   = '#e2e8f0';
    $serif  = "Georgia, 'Times New Roman', serif";
    $sans   = "'Segoe UI', Helvetica, Arial, sans-serif";
@endphp
<!DOCTYPE html>
<html lang="en" xmlns="http://www.w3.org/1999/xhtml">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="x-apple-disable-message-reformatting">
    <meta name="color-scheme" content="light">
    <meta name="supported-color-schemes" content="light">
    <title>{{ $heading ?: 'Oystay' }}</title>
    @include('emails.partials.credit-style')
</head>
<body style="margin:0; padding:0; background-color:{{ $mint }}; -webkit-text-size-adjust:100%;">

{{-- Inbox preview line, hidden in the message body --}}
<div style="display:none; max-height:0; overflow:hidden; opacity:0; color:transparent; font-size:1px; line-height:1px;">{{ $preheader }}</div>

<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:{{ $mint }};">
<tr><td align="center" style="padding:28px 12px;">

    <table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0" style="width:100%; max-width:600px;">

        {{-- Brand header --}}
        <tr>
            <td align="center" style="background-color:{{ $tealD }}; background-image:linear-gradient(135deg, {{ $tealDp }} 0%, {{ $teal }} 100%); border-radius:20px 20px 0 0; padding:30px 24px 26px;">
                <div style="font-family:{{ $serif }}; font-size:34px; line-height:38px; color:#ffffff; letter-spacing:1px;">Oystay</div>
                <div style="font-family:{{ $sans }}; font-size:11px; line-height:16px; color:#ccfbf1; letter-spacing:3px; margin-top:6px; text-transform:uppercase;">Same room. Your price.</div>
            </td>
        </tr>

        {{-- Heading block (optional) --}}
        @if ($heading)
        <tr>
            <td align="center" style="background-color:#ffffff; padding:32px 32px 6px;">
                @if ($icon)
                <table role="presentation" cellpadding="0" cellspacing="0" border="0">
                    <tr><td align="center" width="60" height="60" style="width:60px; height:60px; background-color:#ccfbf1; border-radius:30px; font-family:{{ $sans }}; font-size:28px; line-height:60px; color:{{ $tealDp }}; font-weight:700;">{!! $icon !!}</td></tr>
                </table>
                @endif
                <h1 style="margin:18px 0 8px; font-family:{{ $serif }}; font-size:26px; line-height:32px; font-weight:normal; color:{{ $ink }};">{{ $heading }}</h1>
                @if ($intro)
                <p style="margin:0 0 18px; font-family:{{ $sans }}; font-size:15px; line-height:24px; color:{{ $slate }};">{!! $intro !!}</p>
                @endif
                @if ($reference)
                <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="background-color:{{ $mint }}; border:1px solid {{ $mintB }}; border-radius:14px;">
                    <tr><td align="center" style="padding:12px 28px;">
                        <div style="font-family:{{ $sans }}; font-size:11px; line-height:14px; letter-spacing:2px; text-transform:uppercase; color:{{ $tealD }};">{{ $refLabel }}</div>
                        <div style="font-family:'Courier New', Courier, monospace; font-size:19px; line-height:26px; font-weight:bold; color:{{ $tealDp }}; letter-spacing:1px;">#{{ $reference }}</div>
                    </td></tr>
                </table>
                @endif
            </td>
        </tr>
        @endif

        {{-- Body (each email fills this) --}}
        <tr><td style="background-color:#ffffff; padding:8px 32px 4px;">
            {{ $slot }}
        </td></tr>

        {{-- Closing + copyright + Infinity Flame Soft credit (same footer as every Oystay email) --}}
        <tr>
            <td style="background-color:#ffffff; border-radius:0 0 20px 20px; padding:0;">
                @include('emails.partials.card-footer', ['copyText' => $copyText ?? ('&copy; ' . date('Y') . ' Oystay &middot; Same room. Your price.')])
            </td>
        </tr>
    </table>

    {{-- Below-card note (optional) --}}
    @if ($footerNote)
    <table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0" style="width:100%; max-width:600px;">
        <tr><td align="center" style="padding:20px 16px 8px;">
            <p style="margin:0; font-family:{{ $sans }}; font-size:12px; line-height:19px; color:{{ $muted }};">{!! $footerNote !!}</p>
        </td></tr>
    </table>
    @endif

</td></tr>
</table>

</body>
</html>
