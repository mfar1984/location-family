<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="light">
    <title>{{ $appName }} verification code</title>
</head>
<body style="margin:0; padding:0; background-color:#eef2f7; font-family:'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color:#1f2937;">
    {{-- Preview line shown in the inbox list --}}
    <div style="display:none; max-height:0; overflow:hidden; opacity:0;">
        Your code is {{ $code }}. It expires in {{ $minutes }} minutes.
    </div>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#eef2f7; padding:32px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:520px; background-color:#ffffff; border-radius:16px; overflow:hidden; box-shadow:0 6px 24px rgba(15, 23, 42, 0.08);">

                    {{-- Header --}}
                    <tr>
                        <td style="background-color:#1565c0; background-image:linear-gradient(135deg, #1565c0 0%, #1e88e5 100%); padding:28px 32px;">
                            <table role="presentation" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td style="width:44px; height:44px; background-color:rgba(255,255,255,0.18); border-radius:12px; text-align:center; vertical-align:middle; font-size:22px; line-height:44px;">📍</td>
                                    <td style="padding-left:14px;">
                                        <div style="color:#ffffff; font-size:22px; font-weight:700; letter-spacing:0.2px;">{{ $appName }}</div>
                                        <div style="color:#d6e6fb; font-size:13px; margin-top:2px;">Family Location Tracker</div>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    {{-- Body --}}
                    <tr>
                        <td style="padding:36px 32px 8px;">
                            <h1 style="margin:0 0 12px; font-size:22px; font-weight:700; color:#0f172a;">Confirm your email address</h1>
                            <p style="margin:0; font-size:15px; line-height:1.6; color:#475569;">
                                {{ $name ? "Hi {$name}," : 'Hi,' }}<br>
                                Enter this code on the sign-up page to finish creating your {{ $appName }} account.
                            </p>
                        </td>
                    </tr>

                    {{-- Code --}}
                    <tr>
                        <td align="center" style="padding:28px 32px;">
                            <table role="presentation" cellpadding="0" cellspacing="0">
                                <tr>
                                    @foreach (str_split($code) as $digit)
                                        <td style="padding:0 4px;">
                                            <div style="width:46px; height:58px; line-height:58px; text-align:center; background-color:#f1f6fd; border:2px solid #cfe0f7; border-radius:10px; font-family:'Courier New', Consolas, monospace; font-size:30px; font-weight:700; color:#1565c0;">{{ $digit }}</div>
                                        </td>
                                    @endforeach
                                </tr>
                            </table>
                            <p style="margin:16px 0 0; font-size:13px; color:#64748b;">
                                ⏱ This code expires in <strong style="color:#0f172a;">{{ $minutes }} minutes</strong>.
                            </p>
                        </td>
                    </tr>

                    {{-- Safety note --}}
                    <tr>
                        <td style="padding:0 32px 32px;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#fff8e6; border-left:4px solid #f5a524; border-radius:8px;">
                                <tr>
                                    <td style="padding:14px 16px; font-size:13px; line-height:1.55; color:#7a5300;">
                                        <strong>Keep this code private.</strong> {{ $appName }} staff will never ask you for it.
                                        If you did not try to sign up, you can safely ignore this email.
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    {{-- Footer --}}
                    <tr>
                        <td style="background-color:#f8fafc; border-top:1px solid #e2e8f0; padding:20px 32px; text-align:center; font-size:12px; line-height:1.6; color:#94a3b8;">
                            This is an automatic message, please do not reply.<br>
                            <a href="{{ $siteUrl }}" style="color:#1565c0; text-decoration:none;">{{ preg_replace('#^https?://#', '', $siteUrl) }}</a>
                            &nbsp;·&nbsp; © {{ date('Y') }} {{ $appName }}
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
