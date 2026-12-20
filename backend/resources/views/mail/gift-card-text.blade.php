Dear {{ $card->recipient_name }},

{{ $card->sender_name }} made a donation to {{ $campaign->title }} on your behalf.

{!! $card->message !!}

View your card online: {{ $card->shareUrl() }}

About the campaign
{{ $campaign->title }}, by {{ $campaign->organisation_name }}
{{ $campaign->summary }}

--
Sent with Giftwell on behalf of {{ $card->sender_name }}.
You're receiving this because {{ $card->sender_name }} entered your email address.
