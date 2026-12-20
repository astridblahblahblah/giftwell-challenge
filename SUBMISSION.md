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

- **Cause:** charge, save, and email all ran in one request with nothing catching failure partway through.
  - Connection drops after Stripe charges (`ApiConnectionException`): the request died before saving anything. Charged, no donation, no card.
  - Email provider down: the donation was saved but `Mail::send` threw, so the donor saw an error, retried and was charged again. The card was also marked `sent_at` before the email was attempted.
  - The Stripe webhook endpoint was a TODO, so nothing ever reconciled our records with Stripe's.
- **Donation recorded before charging.** Checkout creates a `pending` donation first and puts its id in the payment intent metadata. Later attempts for the same card reuse that row, then it's marked `paid` or `failed`. A charge can no longer exist without a donation to match.
- **Dropped connections:**
  - retry once straight away with the same idempotency key (Stripe replays the result, no second charge);
  - if still unknown, leave the donation `pending`, return 202, and tell the donor not to pay again;
  - before charging a card that has an interrupted attempt, search Stripe for a succeeded intent for that donation, so switching payment method can't double-charge.
- **Stripe webhook:** verifies the signature (was unverified and logged full payloads with personal data), marks the donation paid on `payment_intent.succeeded` and sends the card, marks it failed on `payment_failed`. Safe to receive twice. A charge it can't match, or a second charge for a paid donation, is logged as an error for a person to follow up, never overwritten.
- **Email off the request path.** `SendGiftCard` is a queued job (the `queue` worker was already running and unused). It sets `sent_at` only after the email goes out, retries with backoff for 48 hours (outlasting the worker's `--tries=3`), and is unique per card so the checkout and the webhook can't both send it.
- **Other Stripe errors:** a processor error before charging returns 502 with "you haven't been charged" (the client now shows 502 messages; other 5xx stay generic).
- **Frontend:** the success screen has a "confirming your payment" state for a 202, and no longer claims the card "has been emailed" when it's only queued.
- **No more promised receipts.** The donation and success steps promised a receipt that nothing sent, which matters most for exactly these donors: charged, no card, and no proof of payment from us. The wording now matches what happens ("Save or print this page as a record of your donation"). Sending a real receipt is a follow-up (see 4).
- **Tests:** `CheckoutFailureTest.php` (9), `StripeWebhookTest.php` (5), `SuccessScreen.test.tsx` (2). The ticket 2 reproductions fail on `main` and pass now.

### Ticket 3 (stretch): "Let recipients view their card online."

- **Unguessable link, not the card id.** Card ids are sequential and `GET /api/cards/{id}` returns the recipient's email, so ids can't go in a link meant to be shared. Each card gets a random 40-character `share_token` (backfilled for existing cards by the migration) and it's kept out of the id-based endpoints.
- **Public endpoint** `GET /api/shared-cards/{token}` returns only what the card shows (names, design, message, sent date, campaign), only for paid cards, and is rate limited.
- **Email:** a "View your card online" button (and the link in the text version), built from `FRONTEND_URL`.
- **Page:** `/cards/{token}` shows the card and campaign, with a "Send your own card" button. One page didn't seem worth a router; `App` checks the path, and nginx already falls back to `index.html`.
- **Fixed on the way:** the HTML email rendered the sender's message as raw HTML, so a sender could put links or markup into someone else's inbox. It's now escaped.
- **Tests:** `SharedCardTest.php` (8), `SharedCardPage.test.tsx` (3). Checked in the browser by clicking the link in a rendered card email.

## 2. Assumptions

Where you'd normally have asked for a product decision or feedback, what did you assume, and why?

- **One paid donation per card.** The wizard creates a new card for every gift, so a second payment for the same card is always a mistake. Donors who want to give again use "Send another card".
- **Repeat from the same donor gets a success response, not an error.** If the first attempt went through, the donor should see their confirmation, not "already paid". Matching on donor email is a weak check, but card ids are guessable and the existing donation is all it reveals (the card endpoint already exposes more).
- **Existing duplicate charges are left alone.** Refunds and donor contact are a product and support decision, so the fix only protects new checkouts and the comms note asks them to decide.
- **Stripe is the source of truth for whether someone paid.** When we can't tell at checkout, the donor is told it's being confirmed and the webhook settles it. A late card is better than a second charge.
- **48 hours of email retries is enough.** After that the job fails and shows up in `failed_jobs`. I'd want an alert on that in production.
- **Historical "charged, no record" cases are out of scope for code.** They predate the `donation_id` metadata, so the webhook can't match them automatically. It logs them as errors. A one-off reconciliation (search Stripe for succeeded intents whose card has no paid donation) is listed under "more time". Like ticket 1, what to do for those donors is product and support's call.

- **Anyone with a card link can see the card** (ticket 3). Campaigns want to share them, so there's no login; the link shows only what the recipient chooses to share by forwarding it. The donation amount isn't shown: what someone gave is the donor's business.

## 3. Trade-offs and alternatives considered

What else did you consider? Why did you choose this approach?

- **Client-generated idempotency key** (UUID per attempt, sent with the request): the usual pattern, but it only protects clients that send it and needs rules about when to make a new one. Deriving the key on the server protects every client, including cached old frontends, with no API change.
- **Unique index on `donations.card_id`:** the strongest guarantee, but production already holds the duplicates this ticket is about, so the migration would fail until they're cleaned up, and pending or failed donations would need excluding. I used an app-level lock and check now; the index can follow the cleanup.
- **A row lock (`lockForUpdate`) instead of a cache lock:** it would hold a database transaction open across the Stripe call, and SQLite ignores it. The cache lock works on both setups.
- **Fixing the shared `Button`:** see Ticket 1 above.
- **Wrapping charge and save in a DB transaction:** doesn't help, since the charge happens outside our database and can't be rolled back. Saving first and settling later handles every failure point.
- **Marking the donation paid and returning success on a dropped connection:** optimistic, but we'd be telling donors they paid when we don't know. Pending plus webhook is honest and still recovers automatically.
- **`Mail::queue` on the mailable instead of a job:** simpler, but `sent_at` would still be set before sending, and there's no single place for the retry window and the "send once" check.
- **A scheduled sweep for stuck pending donations** as well as the webhook: worth adding, but there's no scheduler running in this setup. Noted below.

- **Ticket 3 link built on a random token rather than a signed URL:** signed URLs need no new column, but they're long, and can't be revoked or regenerated without changing the app key. A stored token can be rotated per card later.
- **Stacked PRs:** tickets 2 and 3 target the previous ticket's branch so each diff shows one ticket. Ticket 3 doesn't depend on 1 or 2, but it touches the same model annotations, and stacking avoided a merge conflict.

## 4. What you'd do with more time

- **"Give again" on the success screen:** start a new card with the recipient, message and donor details pre-filled. Today "Send another card" resets the whole wizard, which is friction for repeat givers.
- **Charge amounts in cents, computed on the server.** `(int) ($total * 100)` truncates (a $19.99 total is charged as $19.98), and the server trusts the client's `total` without checking it equals amount + tip.
- **The card step's Next button** has the same double-click gap as Pay (creates duplicate, unpaid cards).
- **Database unique index on paid donations per card,** once existing duplicates are cleaned up.
- **Reconciliation command / scheduled sweep:** settle donations stuck in `pending` from Stripe's records, and find past charges with no donation (ticket 2's historical victims).
- **Manual card resend for support.** For a donation that's paid but whose card never arrived, let support resend it. Things to get right:
  - **Pre-fix data can't be trusted.** The old code set `sent_at` *before* sending, so cards from the email outage look sent. "Paid but `sent_at` empty" finds nothing from before this fix; those cases need the mail provider's delivery logs, or a resend to every paid card in the outage window (some recipients would get two).
  - **`sent_at` means handed to the provider, not delivered.** Bounces and typos in the recipient's address look the same. Support will often need to resend to a *corrected* address, but today the card `PATCH` endpoint is public: anyone with a card id can change the recipient's email, even after payment. That should be locked down before building on it.
  - **There's no admin area or staff login.** The realistic first version is an artisan command (`cards:resend {card} [--to=] [--force]`) that an engineer runs for support. It checks the payment against Stripe, not just our status, and logs who resent what. The longer-term goal is a self-serve support screen, so resends don't take engineer time; that needs staff auth and an audit trail, which is a bigger project.
  - **Partly there already.** Cards whose email job gave up after 48 hours are in `failed_jobs`, and `php artisan queue:retry` resends them today.
- **Alerting** on failed `SendGiftCard` jobs and on the webhook's "unmatched charge" and "second charge" errors.
- **The campaign list is slow** (about 2 seconds in the browser): `total_raised` loads every donation for every campaign. It should be one aggregate query, counting only paid donations.
- **Donor receipt email.** The app promised a receipt in three places but never sent one; ticket 2 removes those promises. Sending a real receipt (queued, like the card) needs product, and possibly legal, input first: in Australia, a tax-deductible receipt has rules about who issues it (the charity or Giftwell), what it must show (ABN, that it's a gift), and how the tip is treated.

- **Ticket 3 follow-ups:** revoke or regenerate a card link, social preview (Open Graph) tags for shared links, and lock down the id-based card endpoints (see 6).

## 5. If you could choose the next project for this codebase, what would it be, and why?

**A support and operations console, behind staff login.**

- Every ticket here ended with "support needs to do something we have no tool for": refund duplicate charges, find donors charged without a record, resend a card that never arrived, correct a recipient's email. Today all of that is an engineer running queries or artisan commands.
- A small internal console (look up a donation or card, see Stripe's record next to ours, resend a card, flag for refund) turns those into support tasks and frees engineering time. It's also where alerting (failed card emails, unmatched charges) can surface.
- It forces the missing piece the app needs anyway: authentication. Staff login is the prerequisite for locking down the card endpoints that are open today.
- The alternative I weighed was a payments-integrity project (money in cents, a reconciliation job, alerts). I'd fold the reconciliation view into the console and treat cents as the tech debt below.

## 6. What's one significant piece of tech debt you'd address in the short term, and why?

**Money is stored and calculated as floats.**

- Amounts are `double` columns, cast to `float`, computed in the browser and turned into cents with `(int) ($total * 100)`, which truncates: a $19.99 total is charged as $19.98. The server also trusts the client's `total` instead of computing amount + tip itself.
- It's short-term because it touches every payment, makes our records disagree with Stripe's by a cent (which makes reconciliation, the thing tickets 1 and 2 depend on, harder), and gets more expensive to fix as data grows.
- Fix: integer cents columns (a migration that converts existing values with rounding), server-side total calculation and validation, and a money value object instead of floats.

**Not tech debt, but more urgent:** the card API is open by sequential id. `GET /api/cards/{id}` returns the recipient's email and message, and `PATCH /api/cards/{id}` saves `$request->all()` into a model with `$guarded = []`, so anyone can enumerate recipient emails, rewrite a card after payment (including where it's sent), or set `donation_id` and `sent_at`. I'd treat that as a security fix to do immediately: only update validated fields, refuse changes once a card is paid, and stop exposing cards by id.

## 7. How you used AI

Where did it help? Where did you override it or correct it? (Put your prompts or session exports in `PROMPTS.md`.)

I used Claude Code throughout, as a pair: it read the code, wrote the tests and fixes, and ran the checks; I set the direction and made the product calls. My prompts are in `PROMPTS.md`, and a full session export is available on request.

**Where it helped**
- Reading the codebase quickly and finding the root causes, including ones the tickets didn't mention (the open card endpoints, the raw-HTML email, cent truncation, the receipt that was never sent).
- Writing reproduction tests first, so each fix was proven against a failing test.
- End-to-end checks in a real browser (double clicks, declines, dropped connections, an SMTP outage, signed webhooks) and running CI locally in Docker when GitHub Actions wouldn't start.

**Where I steered or corrected it**
- **Tests before fixes:** I asked for an assessment of test coverage and reproductions of both tickets before any fix.
- **Side effects before building:** I asked whether ticket 1 would affect existing pending payments, which surfaced that the current code never writes `pending` and that production already holds duplicates (so no database unique index yet).
- **Comms:** I asked for a note to product and support explaining that the fix covers new charges only, so refunds stay their decision.
- **Scope calls:** "Give again" moved to improvements once it was clear it meant re-entering the greeting card, not payment details. The false receipt wording was fixed in ticket 2, with the real receipt email as a follow-up. The manual resend became a future item, with self-serve for support as the goal.
- **Review and process:** I chose stacked PRs for cleaner review, asked for browser checks and screenshots on the PRs, and time-boxed ticket 3 and the CI investigation.
- **Its mistakes I caught or it corrected:** a broken shell comparison when verifying the history rewrite (re-run properly before relying on it), a test helper that hung waiting for input, and stale PHPStan baseline entries that needed removing rather than adding to.
