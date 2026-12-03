@php
    $teal='#14b8a6'; $tealDp='#0f766e'; $ink='#0f1c20'; $slate='#475569'; $muted='#94a3b8'; $mint='#f0fdfa'; $line='#e2e8f0';
    $green='#16a34a'; $greenBg='#f0fdf4'; $greenB='#bbf7d0'; $red='#dc2626'; $redBg='#fef2f2'; $redB='#fecaca';
    $sans="'Segoe UI', Helvetica, Arial, sans-serif";
    $approved = (bool) ($d['approved'] ?? false);
@endphp

<x-mail.layout
    :preheader="$approved
        ? 'Your property is now called '.$d['new_name'].'.'
        : 'The name '.$d['new_name'].' was not accepted — your current name stays.'"
    :heading="$approved ? 'Your new name is live' : 'Name change not accepted'"
    :intro="$approved
        ? 'Hi '.e($d['guest']).', the new name you asked for has been approved and is now showing to guests.'
        : 'Hi '.e($d['guest']).', we could not approve the new name you asked for. Your current name stays in place.'"
    :icon="$approved ? '&#10003;' : '&#9888;'"
    :message="$message ?? null"
    footerNote="You are receiving this because you manage a property on Oystay.">

    {{-- Old → new name --}}
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border:1px solid {{ $line }}; border-radius:12px; margin-top:6px;">
        <tr><td style="padding:16px 18px;">
            <div style="font-family:{{ $sans }}; color:{{ $muted }}; font-size:11px; letter-spacing:1px; text-transform:uppercase;">{{ $approved ? 'Previous name' : 'Current name (unchanged)' }}</div>
            <div style="font-family:{{ $sans }}; color:{{ $slate }}; font-size:15px; margin-top:3px; {{ $approved ? 'text-decoration:line-through;' : '' }}">{{ $d['old_name'] }}</div>

            <div style="font-family:{{ $sans }}; color:{{ $muted }}; font-size:11px; letter-spacing:1px; text-transform:uppercase; margin-top:14px;">{{ $approved ? 'New name' : 'You asked for' }}</div>
            <div style="font-family:{{ $sans }}; color:{{ $approved ? $tealDp : $ink }}; font-size:17px; font-weight:700; margin-top:3px;">{{ $d['new_name'] }}</div>
        </td></tr>
    </table>

    @if (!$approved && !empty($d['reason']))
    {{-- Why it was turned down --}}
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:{{ $redBg }}; border:1px solid {{ $redB }}; border-radius:12px; margin-top:14px;">
        <tr><td style="padding:14px 18px;">
            <div style="font-family:{{ $sans }}; color:{{ $red }}; font-size:11px; letter-spacing:1px; text-transform:uppercase; font-weight:700;">Reason from the team</div>
            <div style="font-family:{{ $sans }}; color:{{ $ink }}; font-size:14px; line-height:21px; margin-top:6px;">{{ $d['reason'] }}</div>
        </td></tr>
    </table>
    @endif

    @if ($approved)
    <p style="margin:16px 0 4px; font-family:{{ $sans }}; font-size:14px; line-height:22px; color:{{ $slate }};">
        The new name now appears in search, on your property page and on new bookings. Nothing else about your property has changed.
    </p>
    @else
    <p style="margin:16px 0 4px; font-family:{{ $sans }}; font-size:14px; line-height:22px; color:{{ $slate }};">
        You can ask for a different name from your property page whenever you are ready.
    </p>
    @endif

    @if (!empty($d['cta_url']))
    {{-- CTA --}}
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"><tr>
        <td align="center" style="padding:18px 0 6px;">
            <table role="presentation" cellpadding="0" cellspacing="0" border="0"><tr>
                <td align="center" style="background-color:{{ $teal }}; background-image:linear-gradient(135deg, {{ $tealDp }} 0%, {{ $teal }} 100%); border-radius:12px;">
                    <a href="{{ $d['cta_url'] }}" style="display:inline-block; padding:14px 36px; font-family:{{ $sans }}; font-size:15px; font-weight:700; color:#ffffff; text-decoration:none; border-radius:12px;">{{ $approved ? 'View your property' : 'Go to your property' }}</a>
                </td>
            </tr></table>
        </td>
    </tr></table>
    @endif

</x-mail.layout>
