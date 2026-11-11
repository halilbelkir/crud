@props([
    'title'   => null,
    'preview' => null,
    'mail'    => null,
])

@php
    $secondary = crudBrand('color.accent');
    $tertiary  = '#1DE6FF';
    $ink       = '#404E74';
    $line      = '#EEF1F7';
    $paper     = '#F7F8FC';

    $strip = ['#2900FF', '#2367FF', '#219EFF', '#1ECAFF', '#1DE6FF', '#001244'];
    $path  = crudBrand('logo.path');
    $logo  = $mail && $path && is_file($path) ? $mail->embedData(file_get_contents($path), basename($path), mime_content_type($path) ?: 'image/png') : crudBrand('logo.horizontal');
    $host  = parse_url(config('app.url'), PHP_URL_HOST);
@endphp

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light only">
    <meta name="supported-color-schemes" content="light only">
    <title>{{ $title ?? crudBrand('name') }}</title>

    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;800&display=swap">

    <style>
        :root
        {
            color-scheme: light only;
            supported-color-schemes: light only;
        }

        .content p
        {
            margin: 0 0 12px;
        }

        .content p:last-child
        {
            margin-bottom: 0;
        }

        @media (max-width: 600px)
        {
            .page-cell
            {
                padding: 16px 0 32px !important;
            }

            .gutter
            {
                padding-left: 24px !important;
                padding-right: 24px !important;
            }
        }
    </style>
</head>
<body style="margin:0; padding:0; background:{{ $paper }}; font-family:Poppins, 'Helvetica Neue', Arial, sans-serif; color:{{ $secondary }};">

    @if ($preview)
        <div style="display:none; max-height:0; overflow:hidden; opacity:0;">{{ $preview }}</div>
    @endif

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:{{ $paper }};">
        <tr>
            <td align="center" class="page-cell" style="padding:40px 24px 64px;">
                <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="width:100%; max-width:600px; background:#FFFFFF; color:{{ $secondary }};">

                    <tr>
                        <td style="padding:0; font-size:0; line-height:0;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                                <tr>
                                    @foreach ($strip as $color)
                                        <td height="6" style="height:6px; background:{{ $color }}; font-size:0; line-height:0;">&nbsp;</td>
                                    @endforeach
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <tr>
                        <td class="gutter" style="padding:40px 48px 0;">
                            <img src="{{ $logo }}" alt="{{ crudBrand('name') }}" width="140" style="display:block; width:140px; height:auto; border:0;">
                        </td>
                    </tr>

                    <tr>
                        <td class="gutter content" style="padding:48px 48px 40px; font-size:15px; line-height:1.7; color:{{ $ink }};">
                            {{ $slot }}
                        </td>
                    </tr>

                    @isset($footnote)
                        <tr>
                            <td class="gutter" style="padding:24px 48px 32px; border-top:1px solid {{ $line }};">
                                {{ $footnote }}
                            </td>
                        </tr>
                    @endisset

                    <tr>
                        <td class="gutter" style="padding:20px 48px; background:{{ $secondary }}; font-size:12px; line-height:1.6; color:rgba(255,255,255,0.7);">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td style="font-size:12px; color:rgba(255,255,255,0.7);">{{ crudBrand('name') }} · Yönetim paneli</td>

                                    @if ($host)
                                        <td align="right" style="font-size:12px; color:{{ $tertiary }};">{{ $host }}</td>
                                    @endif
                                </tr>
                            </table>
                        </td>
                    </tr>

                </table>
            </td>
        </tr>
    </table>

</body>
</html>
