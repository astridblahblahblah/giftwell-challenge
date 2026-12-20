# Submission

Fill this in as part of your PRs. Bullet points are fine. Keep it brief: we'll talk it through together.

## 1. Approach

What did you change for each ticket, and why?

### Ticket 1: "I was charged twice."

- **Cause:** the Pay button stays clickable while it spins (its double-click guard only covers 300ms), and the API had no idea a request was a repeat. Each click created a new Stripe charge and a new donation.
- **Server (the real fix):** `POST /api/donations` now
  - takes a per-card lock, so two requests for the same card can't race each other to Stripe (the loser gets a 409);
  - refuses to charge a card that already has a paid donation: same donor gets their existing donation back (200), anyone else gets a 409;
  - sends Stripe an idempotency key derived from the attempt (card, amount, payment method, metadata), so a repeat can't create a second charge even if it slips past the other checks. Changing the payment method after a decline makes a new key, so donors can still try another card;
  - records donations with `firstOrCreate` on the payment intent id, backed by a new unique index on `stripe_payment_intent_id`.
- **Frontend:** `SummaryStep` ignores Pay while a payment is in flight (ref guard) and marks the button `aria-disabled`. I left the shared legacy `Button` alone: it keeps loading buttons focusable on purpose, and changing it would affect every button in the app.
- **Tests:** `DoubleChargeTest.php` (5 cases) and `SummaryStep.test.tsx` reproduce the ticket and now pass.
- **Comms:** `docs/comms/ticket-1-double-charge.md` tells product and support what went wrong, that the fix covers new checkouts only, and which decisions about existing duplicates (refunds, donor comms, totals) are theirs.

### Ticket 2: "I was charged but the card never arrived."

### Ticket 3 (stretch): "Let recipients view their card online."

## 2. Assumptions

Where you'd normally have asked for a product decision or feedback, what did you assume, and why?

- **One paid donation per card.** The wizard creates a new card for every gift, so a second payment for the same card is always a mistake. Donors who want to give again use "Send another card".
- **Repeat from the same donor gets a success response, not an error.** If the first attempt went through, the donor should see their confirmation, not "already paid". Matching on donor email is a weak check, but card ids are guessable and the existing donation is all it reveals (the card endpoint already exposes more).
- **Existing duplicate charges are left alone.** Refunds and donor contact are a product and support decision, so the fix only protects new checkouts and the comms note asks them to decide.

## 3. Trade-offs and alternatives considered

What else did you consider? Why did you choose this approach?

- **Client-generated idempotency key** (UUID per attempt, sent with the request): the usual pattern, but it only protects clients that send it and needs rules about when to make a new one. Deriving the key on the server protects every client, including cached old frontends, with no API change.
- **Unique index on `donations.card_id`:** the strongest guarantee, but production already holds the duplicates this ticket is about, so the migration would fail until they're cleaned up, and pending or failed donations would need excluding. I used an app-level lock and check now; the index can follow the cleanup.
- **A row lock (`lockForUpdate`) instead of a cache lock:** it would hold a database transaction open across the Stripe call, and SQLite ignores it. The cache lock works on both setups.
- **Fixing the shared `Button`:** see Ticket 1 above.

## 4. What you'd do with more time

- **"Give again" on the success screen:** start a new card with the recipient, message and donor details pre-filled. Today "Send another card" resets the whole wizard, which is friction for repeat givers.
- **Charge amounts in cents, computed on the server.** `(int) ($total * 100)` truncates (a $19.99 total is charged as $19.98), and the server trusts the client's `total` without checking it equals amount + tip.
- **The card step's Next button** has the same double-click gap as Pay (creates duplicate, unpaid cards).
- **Database unique index on paid donations per card,** once existing duplicates are cleaned up.

## 5. If you could choose the next project for this codebase, what would it be, and why?

## 6. What's one significant piece of tech debt you'd address in the short term, and why?

## 7. How you used AI

Where did it help? Where did you override it or correct it? (Put your prompts or session exports in `PROMPTS.md`.)
