<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Join Request Update</title>
</head>
<body style="font-family: Arial, sans-serif; color: #1e293b; line-height: 1.6; max-width: 600px; margin: 0 auto; padding: 20px;">
    <h2 style="color: #0f172a; margin-bottom: 8px;">Update on Your Request to Join {{ $team->name }}</h2>
    <p>Hi {{ $player->name }},</p>
    <p>We're sorry — your request to join <strong>{{ $team->name }}</strong> was not accepted this time. Please don't be discouraged! There are many local cricket teams looking for players near you.</p>
    <p style="margin: 24px 0;">
        <a href="{{ $browseTeamsUrl }}" style="display: inline-block; background-color: #f59e0b; color: #0f172a; text-decoration: none; font-weight: bold; padding: 12px 20px; border-radius: 8px;">
            Browse Teams Near You
        </a>
    </p>
    <p style="font-size: 12px; color: #64748b;">— Team Cricwire</p>
</body>
</html>
