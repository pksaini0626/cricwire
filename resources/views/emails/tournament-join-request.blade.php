<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Tournament Entry Request</title>
</head>
<body style="font-family: Arial, sans-serif; line-height: 1.6; color: #1f2937; max-width: 600px; margin: 0 auto; padding: 20px;">
    <h2 style="color: #0f172a;">New Tournament Entry Request</h2>
    <p>
        <strong>{{ $joinRequest->team?->name }}</strong> has requested to join
        <strong>{{ $joinRequest->tournament?->name }}</strong>.
    </p>

    <p>
        <strong>Captain:</strong> {{ $joinRequest->user?->name ?? 'N/A' }}<br>
        <strong>Captain Contact:</strong> {{ $joinRequest->captain_contact_number }}<br>
        <strong>Squad Selected:</strong> {{ count($selectedPlayerNames) }} / {{ $joinRequest->tournament?->players_per_side ?? 11 }} Players
        @if(!is_null($slotsLeft))
            <br><strong>Slots Left:</strong> {{ $slotsLeft }}
        @endif
        @if($joinRequest->is_waitlist)
            <br><strong style="color: #d97706;">Status: Waitlist (slots currently full)</strong>
        @endif
    </p>

    <p style="font-size: 13px; color: #4b5563;">
        Please contact the captain directly to confirm entry fee and match details outside the system before approving.
    </p>

    <h3 style="color: #0f172a; margin-top: 20px;">Selected Players</h3>
    <ul>
        @foreach ($selectedPlayerNames as $playerName)
            <li>{{ $playerName }}</li>
        @endforeach
    </ul>

    <p style="margin-top: 24px;">
        <a href="{{ $tournamentUrl }}" style="display: inline-block; background: #16a34a; color: #ffffff; padding: 10px 18px; text-decoration: none; border-radius: 6px; font-weight: bold;">
            Review Request in Tournament
        </a>
    </p>
</body>
</html>
