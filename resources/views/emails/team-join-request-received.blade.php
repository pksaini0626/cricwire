<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>New Join Request</title>
</head>
<body style="font-family: Arial, sans-serif; color: #1e293b; line-height: 1.6; max-width: 600px; margin: 0 auto; padding: 20px;">
    <h2 style="color: #0f172a; margin-bottom: 8px;">New Join Request for {{ $team->name }}</h2>
    <p><strong>{{ $player->name }}</strong> has requested to join your team <strong>{{ $team->name }}</strong> on Cricwire.</p>
    @if ($player->city || $player->state)
        <p style="font-size: 14px; color: #475569;">
            Location: {{ collect([$player->city, $player->state])->filter()->implode(', ') }}
        </p>
    @endif
    <p style="margin: 24px 0;">
        <a href="{{ $teamUrl }}" style="display: inline-block; background-color: #f59e0b; color: #0f172a; text-decoration: none; font-weight: bold; padding: 12px 20px; border-radius: 8px;">
            Review Join Request
        </a>
    </p>
    <p style="font-size: 12px; color: #64748b;">— Team Cricwire</p>
</body>
</html>
