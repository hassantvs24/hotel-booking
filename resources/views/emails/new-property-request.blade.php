@php
    $teal='#14b8a6'; $tealDp='#0f766e'; $ink='#0f1c20'; $slate='#475569'; $muted='#94a3b8'; $mint='#f0fdfa'; $line='#e2e8f0'; $amber='#b45309'; $amberBg='#fffbeb'; $amberB='#fde68a';
    $sans="'Segoe UI', Helvetica, Arial, sans-serif";
@endphp

<x-mail.layout
    :preheader="$d['owner'].' applied to list '.$d['title'].' — needs your review.'"
    heading="New property application"
    :intro="'<strong>'.e($d['owner']).'</strong> applied to list a property on Oystay. It is waiting for your review in the admin panel.'"
    icon="&#127976;"
    :reference="$d['reference']"
    refLabel="Request"
    :message="$message ?? null"
    footerNote="You are receiving this because you are an Oystay administrator.">

    {{-- Property --}}
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:{{ $amberBg }}; border:1px solid {{ $amberB }}; border-radius:12px; margin-top:6px;">
        <tr><td align="center" style="padding:16px 18px;">
            <div style="font-family:{{ $sans }}; color:{{ $amber }}; font-size:11px; letter-spacing:1px; text-transform:uppercase; font-weight:700;">Submitted for review</div>
            <div style="font-family:{{ $sans }}; color:{{ $ink }}; font-size:20px; font-weight:700; margin-top:4px;">{{ $d['title'] }}</div>
            @if (!empty($d['type']))<div style="font-family:{{ $sans }}; color:{{ $slate }}; font-size:13px; margin-top:3px;">{{ $d['type'] }}</div>@endif
        </td></tr>
    </table>

    {{-- Applicant + address --}}
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border:1px solid {{ $line }}; border-radius:12px; margin-top:14px;">
        <tr><td style="padding:16px 18px;">
            <div style="font-family:{{ $sans }}; color:{{ $muted }}; font-size:11px; letter-spacing:1px; text-transform:uppercase;">Applicant</div>
            <div style="font-family:{{ $sans }}; color:{{ $ink }}; font-size:15px; font-weight:600; margin-top:3px;">{{ $d['owner'] }}</div>
            @if (!empty($d['owner_email']))<div style="font-family:{{ $sans }}; color:{{ $slate }}; font-size:13.5px; margin-top:2px;">{{ $d['owner_email'] }}</div>@endif
            @if (!empty($d['address']))
            <div style="font-family:{{ $sans }}; color:{{ $muted }}; font-size:11px; letter-spacing:1px; text-transform:uppercase; margin-top:14px;">Address</div>
            <div style="font-family:{{ $sans }}; color:{{ $slate }}; font-size:13.5px; line-height:21px; margin-top:3px;">{{ $d['address'] }}</div>
            @endif
        </td></tr>
    </table>

    <p style="margin:16px 0 4px; font-family:{{ $sans }}; font-size:14px; line-height:22px; color:{{ $slate }};">
        Open the request to check its photos, facilities and the owner's documents (NID and trade licence), then approve or reject it.
    </p>

    {{-- CTA --}}
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"><tr>
        <td align="center" style="padding:18px 0 6px;">
            <table role="presentation" cellpadding="0" cellspacing="0" border="0"><tr>
                <td align="center" style="background-color:{{ $teal }}; background-image:linear-gradient(135deg, {{ $tealDp }} 0%, {{ $teal }} 100%); border-radius:12px;">
                    <a href="{{ $d['cta_url'] }}" style="display:inline-block; padding:14px 36px; font-family:{{ $sans }}; font-size:15px; font-weight:700; color:#ffffff; text-decoration:none; border-radius:12px;">Review this application</a>
                </td>
            </tr></table>
        </td>
    </tr></table>

</x-mail.layout>
