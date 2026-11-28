<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title>@yield('title', config('company.name'))</title>
</head>
<body style="margin:0; padding:0; background:#f1f5f9; font-family:'Segoe UI', Helvetica, Arial, sans-serif; color:#1e293b;">
<div style="display:none; max-height:0; overflow:hidden; opacity:0;">@yield('preheader')</div>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f1f5f9; padding:32px 12px;">
    <tr>
        <td align="center">
            <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="width:100%; max-width:600px;">
                <tr>
                    <td style="padding:0 4px 18px 4px;" align="left">
                        <img src="{{ $message->embed(public_path('images/logo.png')) }}" alt="{{ config('company.name') }}" height="38" style="display:block; height:38px; border:0;">
                    </td>
                </tr>
                <tr>
                    <td style="background:#ffffff; border-radius:16px; overflow:hidden; border:1px solid #e2e8f0;">
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                            <tr><td style="height:6px; background:#0ea5e9; background-image:linear-gradient(90deg,#0369a1,#0ea5e9,#7dd3fc); font-size:0; line-height:0;">&nbsp;</td></tr>
                            <tr>
                                <td style="padding:36px 40px 40px 40px; font-size:15px; line-height:1.65; color:#334155;">
                                    @yield('content')
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>
                <tr>
                    <td align="center" style="padding:22px 12px 0 12px; font-size:12px; line-height:1.6; color:#94a3b8;">
                        <strong style="color:#64748b;">{{ config('company.name') }}</strong><br>
                        {{ config('company.website') }} · {{ config('company.phone') }} · {{ config('company.email') }}<br>
                        <span style="color:#cbd5e1;">This message was sent automatically. Please do not share your reset or invitation links.</span>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>
