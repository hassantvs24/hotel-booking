@php
    $teal='#14b8a6'; $tealDp='#0f766e'; $ink='#0f1c20'; $slate='#475569'; $muted='#94a3b8'; $line='#e2e8f0';
    $sans="'Segoe UI', Helvetica, Arial, sans-serif";
@endphp

<x-mail.layout
    preheader="Confirm your email to finish setting up your Oystay account."
    heading="Confirm your email"
    :intro="'Hi '.e($d['guest']).', welcome to Oystay! Please confirm this is your email address so we can keep your account secure and send you your booking updates.'"
    icon="&#9993;"
    :message="$message ?? null"
    footerNote="If you did not create an Oystay account, you can safely ignore this email — nothing will happen.">

    {{-- CTA --}}
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"><tr>
        <td align="center" style="padding:14px 0 6px;">
            <table role="presentation" cellpadding="0" cellspacing="0" border="0"><tr>
                <td align="center" style="background-color:{{ $teal }}; background-image:linear-gradient(135deg, {{ $tealDp }} 0%, {{ $teal }} 100%); border-radius:12px;">
                    <a href="{{ $d['verify_url'] }}" style="display:inline-block; padding:15px 40px; font-family:{{ $sans }}; font-size:16px; font-weight:700; color:#ffffff; text-decoration:none; border-radius:12px;">Confirm email</a>
                </td>
            </tr></table>
        </td>
    </tr></table>

    <p style="margin:16px 0 4px; font-family:{{ $sans }}; font-size:13px; line-height:20px; color:{{ $muted }}; text-align:center;">
        This link expires in {{ $d['minutes'] }} minutes.
    </p>

    {{-- Fallback link --}}
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#f8fafc; border:1px solid {{ $line }}; border-radius:10px; margin-top:12px;">
        <tr><td style="padding:12px 14px;">
            <div style="font-family:{{ $sans }}; color:{{ $slate }}; font-size:12px; line-height:18px;">Button not working? Copy and paste this link into your browser:</div>
            <div style="font-family:'Courier New', Courier, monospace; color:{{ $tealDp }}; font-size:12px; line-height:18px; word-break:break-all; margin-top:6px;">{{ $d['verify_url'] }}</div>
        </td></tr>
    </table>

</x-mail.layout>
