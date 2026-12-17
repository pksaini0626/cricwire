<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>{{ $headline }}</title>
</head>
<body style="font-family: Arial, sans-serif; background-color: #0f172a; color: #e2e8f0; padding: 24px;">
    <div style="max-width: 560px; margin: 0 auto; background-color: #1e293b; border-radius: 12px; padding: 24px; border: 1px solid #334155;">
        <h2 style="color: #fbbf24; margin-top: 0;">{{ $headline }}</h2>
        <p style="font-size: 14px; line-height: 1.6; color: #cbd5e1;">{{ $bodyText }}</p>

        <div style="background-color: #0f172a; border-radius: 8px; padding: 14px; margin: 16px 0; font-size: 13px; color: #94a3b8;">
            <div><strong>Challenger:</strong> {{ $challenge->challengerTeam?->name }}</div>
            @if($challenge->opponentTeam)
                <div><strong>Opponent:</strong> {{ $challenge->opponentTeam->name }}</div>
            @else
                <div><strong>Target Area:</strong> {{ $challenge->target_district }}, {{ $challenge->target_state }}</div>
            @endif
            <div><strong>Match Date:</strong> {{ $challenge->match_date?->format('d M Y') }} at {{ \Carbon\Carbon::parse($challenge->start_time)->format('h:i A') }}</div>
            <div><strong>Format:</strong> {{ $challenge->overs ? $challenge->overs . ' Overs' : ucfirst(str_replace('_', ' ', $challenge->match_type)) }} • {{ $challenge->players_per_side }}v{{ $challenge->players_per_side }}</div>
        </div>

        <a href="{{ $actionUrl }}" style="display: inline-block; background-color: #f59e0b; color: #0f172a; text-decoration: none; font-weight: bold; padding: 10px 18px; border-radius: 8px; font-size: 14px;">
            {{ $actionLabel }}
        </a>

        <p style="font-size: 11px; color: #64748b; margin-top: 20px;">
            You received this notification from CricWire Local Cricket.
        </p>
    </div>
</body>
</html>
