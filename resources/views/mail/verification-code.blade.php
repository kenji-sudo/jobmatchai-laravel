<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"></head>
<body style="margin:0;background:#eaf1f8;font-family:Arial,sans-serif;color:#f4f7fc">
<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background:#eaf1f8"><tr><td align="center" style="padding:20px 10px">
<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:560px;background:#101e30;border:1px solid #cda64b;border-radius:18px;overflow:hidden">
<tr><td bgcolor="#10365f" style="padding:20px 22px;color:#ffffff;background:#10365f;border-bottom:4px solid #ffd15b">
<table role="presentation" width="100%" cellspacing="0" cellpadding="0"><tr><td valign="middle"><strong style="font-size:23px;line-height:1.25;color:#ffffff">WCC JobMatch<span style="color:#ffd15b">AI</span></strong><br><span style="font-size:11px;letter-spacing:2px;color:#dce9fa">ACCOUNT SECURITY</span></td><td width="88" align="right" valign="middle"><img src="{{ $message->embed(resource_path('mail/jayjay-mascot.png')) }}" width="84" height="84" alt="Jay-Jay" style="display:block;border:0;width:84px;height:84px"></td></tr></table>
</td></tr>
<tr><td bgcolor="#101e30" style="padding:28px 22px;color:#f4f7fc">
<p style="margin:0 0 10px;color:#ffd15b;font-size:11px;font-weight:bold;letter-spacing:2px">SECURE YOUR ACCOUNT</p>
<h1 style="font-size:26px;line-height:1.25;margin:0 0 14px;color:#ffffff">{{ $title }}</h1>
<p style="margin:0 0 18px;line-height:1.6;color:#e2eaf5">Use this one-time verification code:</p>
<table role="presentation" width="100%" cellspacing="0" cellpadding="0"><tr><td bgcolor="#17365a" align="center" style="padding:20px 8px;border:1px solid #ffd15b;border-radius:12px;color:#ffffff;font-size:34px;font-weight:bold;letter-spacing:6px;font-family:Arial,sans-serif">{{ $code }}</td></tr></table>
<p style="margin:20px 0 12px;line-height:1.6;color:#e2eaf5"><strong style="color:#ffd15b">Valid for 10 minutes.</strong> Use once only. A successful resend replaces earlier codes.</p>
<table role="presentation" width="100%" cellspacing="0" cellpadding="0"><tr><td bgcolor="#20354c" style="padding:14px;border-left:3px solid #ffd15b;color:#edf3fc;font-size:13px;line-height:1.6"><strong style="color:#ffd15b">A security reminder from Jay-Jay</strong><br>Never share your verification code. JobMatchAI staff will never ask for it.</td></tr></table>
<p style="margin:18px 0 0;font-size:13px;line-height:1.6;color:#c6d4e5">{{ $title === 'Reset your password' ? 'If you did not request a password reset, ignore this email. Your password stays the same.' : 'If you did not request registration, ignore this email.' }}</p></td></tr>
<tr><td bgcolor="#142b43" style="padding:18px 22px;border-top:1px solid #37516d;color:#c6d4e5;font-size:12px;line-height:1.6"><strong style="color:#ffffff">World Citi Colleges · JobMatchAI</strong><br>Automated security notification. Please do not reply.</td></tr>
</table></td></tr></table></body></html>
