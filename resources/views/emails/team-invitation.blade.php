<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Team Invitation — CricWire</title>
</head>
<body style="margin:0;padding:0;background-color:#0f172a;font-family:Arial,Helvetica,sans-serif;color:#e2e8f0;">
    <table width="100%" cellpadding="0" cellspacing="0" style="background-color:#0f172a;padding:32px 16px;">
        <tr>
            <td align="center">
                <table width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background-color:#1e293b;border:1px solid #334155;border-radius:16px;overflow:hidden;">
                    <tr>
                        <td style="padding:28px 28px 20px;border-bottom:1px solid #334155;">
                            <div style="font-size:12px;font-weight:bold;letter-spacing:1.2px;text-transform:uppercase;color:#f59e0b;">
                                CricWire Local Cricket
                            </div>
                            <h1 style="margin:8px 0 0;font-size:22px;line-height:1.3;color:#ffffff;">
                                You're invited to join {{ $team->name }}!
                            </h1>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:24px 28px;font-size:15px;line-height:1.6;color:#cbd5e1;">
                            <p style="margin:0 0 16px;">
                                @if($invitedBy)
                                    <strong>{{ $invitedBy->name }}</strong> has invited you to join their local cricket team
                                    <strong style="color:#ffffff;">{{ $team->name }}</strong>
                                @else
                                    You have been invited to join <strong style="color:#ffffff;">{{ $team->name }}</strong>
                                @endif
                                @if($team->city || $team->state)
                                    ({{ collect([$team->city, $team->state])->filter()->implode(', ') }})
                                @endif
                                on CricWire.
                            </p>
                            <p style="margin:0 0 24px;">
                                Click the button below to accept the invitation, join the squad, and track live matches &amp; scorecards for free.
                            </p>
                            <table cellpadding="0" cellspacing="0" style="margin:0 0 24px;">
                                <tr>
                                    <td style="border-radius:10px;background-color:#f59e0b;">
                                        <a href="{{ $inviteUrl }}"
                                           style="display:inline-block;padding:12px 24px;font-size:14px;font-weight:bold;color:#0f172a;text-decoration:none;">
                                            Join {{ $team->name }}
                                        </a>
                                    </td>
                                </tr>
                            </table>
                            <p style="margin:0;font-size:12px;color:#94a3b8;word-break:break-all;">
                                Or copy this link: <a href="{{ $inviteUrl }}" style="color:#fbbf24;">{{ $inviteUrl }}</a>
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:16px 28px;background-color:#0f172a;font-size:12px;color:#64748b;text-align:center;">
                            CricWire &bull; 100% Free Local Cricket Scoring &amp; Tournaments
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
