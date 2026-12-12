@php
    $teal='#14b8a6'; $tealDp='#0f766e'; $ink='#0f1c20'; $slate='#475569'; $muted='#94a3b8'; $mint='#f0fdfa'; $line='#e2e8f0'; $amber='#b45309'; $amberBg='#fffbeb'; $amberB='#fde68a';
    $sans="'Segoe UI', Helvetica, Arial, sans-serif";
@endphp

<x-mail.layout
    :preheader="$d['owner'].' wants to rename a property to '.$d['new_name'].'.'"
    heading="Name change to review"
    :intro="'<strong>'.e($d['owner']).'</strong> asked to rename a property. The current name stays live until you approve it.'"
    icon="&#9998;"
    :message="$message ?? null"
    footerNote="You are receiving this because you are an Oystay administrator.">

    {{-- Old → new name --}}
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border:1px solid {{ $line }}; border-radius:12px; margin-top:6px;">
        <tr><td style="padding:16px 18px;">
            <div style="font-family:{{ $sans }}; color:{{ $muted }}; font-size:11px; letter-spacing:1px; text-transform:uppercase;">Current name</div>
            <div style="font-family:{{ $sans }}; color:{{ $slate }}; font-size:15px; margin-top:3px;">{{ $d['old_name'] }}</div>

            <div style="font-family:{{ $sans }}; color:{{ $muted }}; font-size:11px; letter-spacing:1px; text-transform:uppercase; margin-top:14px;">Wants to be called</div>
            <div style="font-family:{{ $sans }}; color:{{ $tealDp }}; font-size:17px; font-weight:700; margin-top:3px;">{{ $d['new_name'] }}</div>
        </td></tr>
    </table>

    {{-- Applicant --}}
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border:1px solid {{ $line }}; border-radius:12px; margin-top:14px;">
        <tr><td style="padding:14px 18px;">
            <div style="font-family:{{ $sans }}; color:{{ $muted }}; font-size:11px; letter-spacing:1px; text-transform:uppercase;">Asked by</div>
            <div style="font-family:{{ $sans }}; color:{{ $ink }}; font-size:15px; font-weight:600; margin-top:3px;">{{ $d['owner'] }}</div>
            @if (!empty($d['owner_email']))<div style="font-family:{{ $sans }}; color:{{ $slate }}; font-size:13.5px; margin-top:2px;">{{ $d['owner_email'] }}</div>@endif
        </td></tr>
    </table>

    <p style="margin:16px 0 4px; font-family:{{ $sans }}; font-size:14px; line-height:22px; color:{{ $slate }};">
        Approve the new name to make it live everywhere, or turn it down with a reason the owner will read.
    </p>

    {{-- CTA --}}
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"><tr>
        <td align="center" style="padding:18px 0 6px;">
            <table role="presentation" cellpadding="0" cellspacing="0" border="0"><tr>
                <td align="center" style="background-color:{{ $teal }}; background-image:linear-gradient(135deg, {{ $tealDp }} 0%, {{ $teal }} 100%); border-radius:12px;">
                    <a href="{{ $d['cta_url'] }}" style="display:inline-block; padding:14px 36px; font-family:{{ $sans }}; font-size:15px; font-weight:700; color:#ffffff; text-decoration:none; border-radius:12px;">Review name changes</a>
                </td>
            </tr></table>
        </td>
    </tr></table>

</x-mail.layout>
