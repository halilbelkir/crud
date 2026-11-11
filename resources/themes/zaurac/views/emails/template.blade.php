@php
    $primary   = crudBrand('color.primary');
    $secondary = crudBrand('color.accent');
    $ink       = '#404E74';
    $paper     = '#F7F8FC';
    $eyebrow   = \crudPackage\Support\MailTemplates::definition($key ?? '')['title'] ?? null;
@endphp

<x-crudPackage::emails.layout :title="$template['heading']" :preview="$template['preview']" :mail="$message ?? null">

    @if ($eyebrow)
        <p style="margin:0; font-size:12px; font-weight:500; letter-spacing:0.24em; text-transform:uppercase; color:{{ $primary }};">{{ $eyebrow }}</p>
    @endif

    @if (filled($template['heading']))
        <h1 style="margin:{{ $eyebrow ? '14px' : '0' }} 0 0; font-size:36px; font-weight:800; line-height:1.05; letter-spacing:-0.03em; color:{{ $secondary }};">{{ $template['heading'] }}</h1>
    @endif

    @if (filled($template['content']))
        <div style="margin:24px 0 0; font-size:15px; line-height:1.7; color:{{ $ink }};">
            {!! $template['content'] !!}
        </div>
    @endif

    @if ($url && filled($template['button']))
        <table role="presentation" cellpadding="0" cellspacing="0" style="margin:32px 0 0;">
            <tr>
                <td style="background:#1DE6FF;">
                    <a href="{{ $url }}" style="display:inline-block; padding:18px 32px; font-size:16px; font-weight:600; line-height:1; letter-spacing:0.02em; color:{{ $secondary }}; text-decoration:none;">{{ $template['button'] }}</a>
                </td>
            </tr>
        </table>
    @endif

    @if (filled($template['note']))
        <div style="margin:32px 0 0; padding:16px 20px; background:{{ $paper }}; border-left:3px solid {{ $secondary }}; font-size:13px; line-height:1.6; color:{{ $ink }};">
            {!! $template['note'] !!}
        </div>
    @endif

    @if ($url)
        <x-slot:footnote>
            <p style="margin:0; font-size:12px; line-height:1.6; color:{{ $ink }};">Düğme çalışmıyorsa bu adresi tarayıcınıza yapıştırın:</p>
            <p style="margin:6px 0 0; font-family:'SF Mono', Menlo, ui-monospace, monospace; font-size:12px; line-height:1.6; word-break:break-all;"><a href="{{ $url }}" style="color:{{ $primary }}; text-decoration:none;">{{ $url }}</a></p>
        </x-slot:footnote>
    @endif

</x-crudPackage::emails.layout>
