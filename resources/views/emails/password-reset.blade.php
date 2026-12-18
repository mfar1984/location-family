<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="light">
    <title>Reset your {{ $appName }} password</title>
</head>
<body style="margin:0; padding:0; background-color:#eef2f7; font-family:'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color:#1f2937;">
    <div style="display:none; max-height:0; overflow:hidden; opacity:0;">
        Choose a new password for {{ $username }}. The link expires in {{ $minutes }} minutes.
    </div>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#eef2f7; padding:32px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:520px; background-color:#ffffff; border-radius:16px; overflow:hidden; box-shadow:0 6px 24px rgba(15, 23, 42, 0.08);">

                    <tr>
                        <td style="background-color:#1565c0; background-image:linear-gradient(135deg, #1565c0 0%, #1e88e5 100%); padding:28px 32px;">
                            <table role="presentation" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td style="width:44px; height:44px; background-color:rgba(255,255,255,0.18); border-radius:12px; text-align:center; vertical-align:middle; font-size:22px; line-height:44px;">🔑</td>
                                    <td style="padding-left:14px;">
                                        <div style="color:#ffffff; font-size:22px; font-weight:700;">{{ $appName }}</div>
                                        <div style="color:#d6e6fb; font-size:13px; margin-top:2px;">Family Location Tracker</div>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <tr>
                        <td style="padding:36px 32px 8px;">
                            <h1 style="margin:0 0 12px; font-size:22px; font-weight:700; color:#0f172a;">Reset your password</h1>
                            <p style="margin:0; font-size:15px; line-height:1.6; color:#475569;">
                                Hi {{ $name }},<br>
                                A {{ $appName }} administrator sent you this link to choose a new password for your account
                                <strong style="color:#0f172a;">{{ $username }}</strong>.
                            </p>
                        </td>
                    </tr>

                    <tr>
                        <td align="center" style="padding:28px 32px 12px;">
                            <table role="presentation" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td style="border-radius:10px; background-color:#1565c0;">
                                        <a href="{{ $url }}" style="display:inline-block; padding:15px 36px; font-size:16px; font-weight:700; color:#ffffff; text-decoration:none; border-radius:10px;">Choose a new password</a>
                                    </td>
                                </tr>
                            </table>
                            <p style="margin:16px 0 0; font-size:13px; color:#64748b;">
                                ⏱ The link works once and expires in <strong style="color:#0f172a;">{{ $minutes }} minutes</strong>.
                            </p>
                        </td>
                    </tr>

                    <tr>
                        <td style="padding:16px 32px 8px;">
                            <p style="margin:0; font-size:12px; line-height:1.6; color:#94a3b8;">
                                Button not working? Copy this link into your browser:<br>
                                <a href="{{ $url }}" style="color:#1565c0; word-break:break-all;">{{ $url }}</a>
                            </p>
                        </td>
                    </tr>

                    <tr>
                        <td style="padding:16px 32px 32px;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#fff8e6; border-left:4px solid #f5a524; border-radius:8px;">
                                <tr>
                                    <td style="padding:14px 16px; font-size:13px; line-height:1.55; color:#7a5300;">
                                        Your old password keeps working until you choose a new one.
                                        If you did not expect this email, you can safely ignore it.
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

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
