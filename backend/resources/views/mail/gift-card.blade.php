<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>A gift for {{ $card->recipient_name }}</title>
</head>
<body style="margin:0; padding:0; background-color:#f6f5f2; font-family:-apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color:#27272a;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f6f5f2;">
    <tr>
        <td align="center" style="padding:32px 16px;">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px; background-color:#ffffff; border-radius:16px; overflow:hidden; box-shadow:0 1px 3px rgba(0,0,0,0.08);">
                <tr>
                    <td style="background-color:{{ $palette['background'] }}; background-image:{{ $palette['gradient'] }}; padding:48px 32px; text-align:center; color:{{ $palette['ink'] }};">
                        <p style="margin:0 0 8px; font-size:14px; letter-spacing:0.08em; text-transform:uppercase; opacity:0.85;">A gift for you</p>
                        <h1 style="margin:0; font-size:30px; line-height:1.2; font-weight:700;">Dear {{ $card->recipient_name }}</h1>
                    </td>
                </tr>
                <tr>
                    <td style="padding:32px;">
                        <p style="margin:0 0 24px; font-size:18px; line-height:1.5;">
                            <strong>{{ $card->sender_name }}</strong> made a donation to
                            <strong>{{ $campaign->title }}</strong> on your behalf.
                        </p>

                        <div style="margin:0 0 24px; padding:20px 24px; background-color:#fafaf9; border-left:4px solid {{ $palette['background'] }}; border-radius:8px; font-size:16px; line-height:1.6;">
                            {!! nl2br(e($card->message)) !!}
                        </div>

                        <p style="margin:0 0 32px; text-align:center;">
                            <a href="{{ $card->shareUrl() }}" style="display:inline-block; padding:12px 24px; background-color:{{ $palette['background'] }}; color:{{ $palette['ink'] }}; border-radius:999px; font-size:16px; font-weight:600; text-decoration:none;">View your card online</a>
                        </p>

                        <p style="margin:0 0 4px; font-size:14px; color:#52525b;">About the campaign</p>
                        <p style="margin:0 0 4px; font-size:16px; font-weight:600;">{{ $campaign->title }}</p>
                        <p style="margin:0 0 4px; font-size:14px; color:#52525b;">by {{ $campaign->organisation_name }}</p>
                        <p style="margin:0; font-size:14px; line-height:1.5; color:#3f3f46;">{{ $campaign->summary }}</p>
                    </td>
                </tr>
                <tr>
                    <td style="padding:20px 32px; background-color:#fafaf9; font-size:12px; line-height:1.5; color:#71717a; text-align:center;">
                        Sent with Giftwell on behalf of {{ $card->sender_name }}.<br>
                        You're receiving this because {{ $card->sender_name }} entered your email address.
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>
