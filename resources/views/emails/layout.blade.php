<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'BlitzHire')</title>
</head>
<body style="margin:0; padding:0; background-color:#f4f4f5; font-family:Arial, Helvetica, sans-serif; color:#18181b;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color:#f4f4f5; padding:32px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="max-width:600px; background-color:#ffffff; border:1px solid #e4e4e7; border-radius:10px; overflow:hidden;">
                    <!-- Header -->
                    <tr>
                        <td style="background-color:#ffffff; border-bottom:3px solid #FF7200; padding:20px 32px;">
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0">
                                <tr>
                                    <td valign="middle">
                                        @php
                                            $logoPath = public_path('images/logo-cbn-icon-gitlab-dark.png');
                                            $logoSrc = (isset($message) && method_exists($message, 'embed') && is_file($logoPath))
                                                ? $message->embed($logoPath)
                                                : asset('images/logo-cbn-icon-gitlab-dark.png');
                                        @endphp
                                        <table role="presentation" cellspacing="0" cellpadding="0" border="0" style="background-color:#000000; border-radius:6px;">
                                            <tr>
                                                <td valign="middle" style="padding:8px 10px 8px 12px;">
                                                    <img src="{{ $logoSrc }}" alt="BlitzHire CBN" width="44" style="display:block; width:44px; height:auto; border:0;">
                                                </td>
                                                <td valign="middle" style="padding:8px 14px 8px 0; font-size:20px; font-weight:800; letter-spacing:0.8px; color:#ffffff; text-transform:uppercase; line-height:1;">
                                                    BLITZ<span style="color:#FF7200;">HIRE</span>
                                                    <div style="font-size:9px; font-weight:600; color:#d4d4d8; letter-spacing:1.2px; margin-top:3px;">
                                                        CYBERS BLITZ NUSANTARA
                                                    </div>
                                                </td>
                                            </tr>
                                        </table>
                                    </td>
                                    <td align="right" valign="middle" style="font-size:11px; color:#71717a; text-transform:uppercase; letter-spacing:0.8px; font-weight:700;">
                                        @yield('category', 'Pemberitahuan Resmi')
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <!-- Body -->
                    <tr>
                        <td style="padding:32px;">
                            @yield('content')
                        </td>
                    </tr>

                    <!-- Footer -->
                    <tr>
                        <td style="background-color:#fafafa; border-top:1px solid #e4e4e7; padding:20px 32px; font-size:12px; color:#71717a; line-height:1.5;">
                            <p style="margin:0 0 6px;">
                                <strong style="color:#18181b;">PT Cybers Blitz Nusantara</strong> — Sistem Rekrutmen BlitzHire
                            </p>
                            <p style="margin:0;">
                                Email ini dikirim secara otomatis oleh sistem. Mohon tidak membalas email ini. Jika Anda memerlukan bantuan, silakan hubungi tim HRD kami.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
