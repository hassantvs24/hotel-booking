@php
    $teal='#14b8a6'; $tealDp='#0f766e'; $ink='#0f1c20'; $slate='#475569'; $muted='#94a3b8'; $mint='#f0fdfa'; $line='#e2e8f0'; $amber='#f59e0b';
    $sans="'Segoe UI', Helvetica, Arial, sans-serif";
    $full = (int) floor(($d['rating'] ?? 0) / 2);           // 10-point score → up to 5 stars
    $half = (($d['rating'] ?? 0) / 2 - $full) >= 0.5;
@endphp

<x-mail.layout
    :preheader="$d['guest'].' rated '.$d['hotel'].' '.$d['rating'].'/10'"
    heading="You have a new review"
    :intro="'<strong>'.e($d['guest']).'</strong> reviewed your property after their stay.'"
    icon="&#9733;"
    :message="$message ?? null"
    footerNote="You are receiving this because a guest reviewed your property on Oystay.">

    {{-- Rating --}}
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border:1px solid {{ $line }}; border-radius:12px; margin-top:6px;">
        <tr><td style="padding:18px;">
            <div style="font-family:{{ $sans }}; color:{{ $tealDp }}; font-size:16px; font-weight:700;">{{ $d['hotel'] }}</div>
            @if (!empty($d['room']))<div style="font-family:{{ $sans }}; color:{{ $slate }}; font-size:13px; margin-top:3px;">{{ $d['room'] }}@if(!empty($d['dates'])) &middot; {{ $d['dates'] }}@endif</div>@endif

            <div style="margin-top:12px;">
                <span style="font-family:{{ $sans }}; font-size:28px; font-weight:700; color:{{ $ink }};">{{ rtrim(rtrim(number_format($d['rating'] ?? 0, 1), '0'), '.') }}</span>
                <span style="font-family:{{ $sans }}; font-size:14px; color:{{ $muted }};">/10</span>
                <span style="font-family:{{ $sans }}; font-size:18px; color:{{ $amber }}; letter-spacing:2px; margin-left:8px;">{{ str_repeat('★', $full) }}@if($half)&#189;@endif{{ str_repeat('☆', max(0, 5 - $full - ($half?1:0))) }}</span>
            </div>

            @if (!empty($d['comment']))
            <div style="margin-top:14px; padding:14px 16px; background:{{ $mint }}; border-radius:10px; font-family:{{ $sans }}; color:{{ $ink }}; font-size:14px; line-height:1.6;">&ldquo;{{ $d['comment'] }}&rdquo;</div>
            @endif

            @if (!empty($d['scores']))
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-top:12px;">
                @foreach ($d['scores'] as $label => $val)
                <tr>
                    <td style="padding:5px 0; font-family:{{ $sans }}; font-size:13px; color:{{ $slate }};">{{ $label }}</td>
                    <td align="right" style="padding:5px 0; font-family:{{ $sans }}; font-size:13px; color:{{ $ink }}; font-weight:600;">{{ rtrim(rtrim(number_format($val, 1), '0'), '.') }}/10</td>
                </tr>
                @endforeach
            </table>
            @endif
        </td></tr>
    </table>

    {{-- CTA --}}
    @if (!empty($d['cta_url']))
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"><tr>
        <td align="center" style="padding:24px 0 6px;">
            <table role="presentation" cellpadding="0" cellspacing="0" border="0"><tr>
                <td align="center" style="background-color:{{ $teal }}; background-image:linear-gradient(135deg, {{ $tealDp }} 0%, {{ $teal }} 100%); border-radius:12px;">
                    <a href="{{ $d['cta_url'] }}" style="display:inline-block; padding:14px 34px; font-family:{{ $sans }}; font-size:15px; font-weight:700; color:#ffffff; text-decoration:none; border-radius:12px;">View &amp; reply</a>
                </td>
            </tr></table>
            <p style="font-family:{{ $sans }}; color:{{ $muted }}; font-size:12.5px; margin:12px 2px 0; line-height:1.6;">A thoughtful reply shows future guests you care.</p>
        </td>
    </tr></table>
    @endif

</x-mail.layout>
