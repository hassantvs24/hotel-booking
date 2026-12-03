@php
    $teal='#14b8a6'; $tealDp='#0f766e'; $ink='#0f1c20'; $slate='#475569'; $muted='#94a3b8'; $mint='#f0fdfa'; $line='#e2e8f0';
    $sans="'Segoe UI', Helvetica, Arial, sans-serif";
    $rows = $d['rows'] ?? [];
@endphp

<x-mail.layout
    :preheader="$d['count'].' arriving tomorrow at '.$d['hotel'].'.'"
    :heading="$d['count'].' arriving tomorrow'"
    :intro="'Here is who is checking in to <strong>'.e($d['hotel']).'</strong> tomorrow.'"
    icon="&#128197;"
    :message="$message ?? null"
    footerNote="You are receiving this because you manage this property on Oystay.">

    {{-- Arrivals list --}}
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border:1px solid {{ $line }}; border-radius:12px; margin-top:6px;">
        @foreach ($rows as $r)
        <tr>
            <td style="padding:12px 16px; border-bottom:{{ !$loop->last ? '1px solid '.$line : 'none' }};">
                <div style="font-family:{{ $sans }}; color:{{ $ink }}; font-size:14px; font-weight:600;">{{ $r['guest'] }}</div>
                <div style="font-family:{{ $sans }}; color:{{ $slate }}; font-size:13px; margin-top:3px;">
                    {{ $r['room'] }}@if(!empty($r['nights'])) &middot; {{ $r['nights'] }} {{ $r['nights'] == 1 ? 'night' : 'nights' }}@endif @if(!empty($r['ref']))&middot; #{{ $r['ref'] }}@endif
                </div>
            </td>
        </tr>
        @endforeach
    </table>

    {{-- CTA --}}
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"><tr>
        <td align="center" style="padding:18px 0 6px;">
            <table role="presentation" cellpadding="0" cellspacing="0" border="0"><tr>
                <td align="center" style="background-color:{{ $teal }}; background-image:linear-gradient(135deg, {{ $tealDp }} 0%, {{ $teal }} 100%); border-radius:12px;">
                    <a href="{{ $d['dashboard_url'] }}" style="display:inline-block; padding:14px 34px; font-family:{{ $sans }}; font-size:15px; font-weight:700; color:#ffffff; text-decoration:none; border-radius:12px;">Open dashboard</a>
                </td>
            </tr></table>
        </td>
    </tr></table>

</x-mail.layout>
