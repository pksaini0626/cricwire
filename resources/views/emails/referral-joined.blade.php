<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Referral Joined - CricWire</title>
</head>
<body style="margin:0;padding:0;background-color:#020617;font-family:Arial,Helvetica,sans-serif;color:#e2e8f0;">
    <table width="100%" cellpadding="0" cellspacing="0" style="background-color:#020617;padding:32px 16px;">
        <tr>
            <td align="center">
                <table width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background-color:#0f172a;border:1px solid #1e293b;border-radius:16px;overflow:hidden;">
                    <tr>
                        <td style="padding:24px 28px;border-bottom:1px solid #1e293b;background-color:#0b1220;">
                            <span style="font-size:20px;font-weight:900;color:#f59e0b;letter-spacing:0.5px;">CRICWIRE</span>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:28px;">
                            <h1 style="margin:0 0 12px;font-size:22px;color:#ffffff;">New Referral Joined! 🎉</h1>
                            <p style="margin:0 0 16px;font-size:14px;line-height:1.6;color:#cbd5e1;">
                                Hi <strong>{{ $referrer->name }}</strong>,
                            </p>
                            <p style="margin:0 0 16px;font-size:14px;line-height:1.6;color:#cbd5e1;">
                                Great news! <strong>{{ $referredUser->name }}</strong> just joined CricWire using your referral link.
                            </p>
                            @if($bonusGems > 0)
                                <div style="margin:18px 0;padding:14px 16px;background-color:#064e3b;border:1px solid #10b981;border-radius:10px;color:#a7f3d0;font-size:14px;font-weight:bold;">
                                    You earned +{{ $bonusGems }} CricGems as a referral bonus!
                                </div>
                            @endif
                            <p style="margin:24px 0 0;">
                                <a href="{{ $dashboardUrl }}" style="display:inline-block;padding:12px 24px;background-color:#10b981;color:#020617;text-decoration:none;font-weight:bold;font-size:14px;border-radius:10px;">
                                    Go to Dashboard →
                                </a>
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:18px 28px;border-top:1px solid #1e293b;font-size:12px;color:#64748b;text-align:center;">
                            © {{ date('Y') }} CricWire.in — Love. Play. Cricket. Repeat.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
