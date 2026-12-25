<!DOCTYPE html>
<html lang="en">
<head><meta charset="utf-8"></head>
<body style="font-family: Arial, sans-serif; background: #050E1A; color: #E2E8F0; padding: 24px;">
    <div style="max-width: 560px; margin: 0 auto; background: #071626; border: 1px solid #1E293B; border-radius: 12px; padding: 24px;">
        <h2 style="color: #22C55E; margin-top: 0;">Contact Information Request</h2>
        <p>Hi {{ $receiver->name }},</p>
        <p><strong>{{ $requester->name }}</strong>@if($requester->captain_username) (@{{ $requester->captain_username }})@endif has requested access to your contact number on CricWire Local Cricket.</p>
        @if(!empty($noteMessage))
            <p style="background: #0F172A; border-left: 3px solid #22C55E; padding: 10px 14px; color: #CBD5E1;">
                "{{ $noteMessage }}"
            </p>
        @endif
        <p style="margin-top: 20px;">
            <a href="{{ $profileUrl }}" style="color: #22C55E; font-weight: bold; text-decoration: underline;">
                Review &amp; Respond on CricWire &rarr;
            </a>
        </p>
        <p style="font-size: 12px; color: #94A3B8; margin-top: 24px;">
            Your phone number stays completely hidden unless you accept this request. You can revoke access at any time.
        </p>
    </div>
</body>
</html>
