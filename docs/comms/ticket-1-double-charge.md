# Double charges at checkout: what happened and what's fixed

**For:** Product, Support
**Ticket:** "I was charged twice."

## What was happening

When a payment was slow, the Pay button kept spinning but stayed clickable. Clicking it again sent a second payment. Nothing on our side recognised the repeat, so the donor was charged twice and we recorded two donations for the same card. Clicking "Try again" after an error had the same effect.

## What's fixed

From the release of this fix, **new** checkouts are protected:

- The page sends only one payment at a time, however often Pay is clicked.
- Our server charges each card at most once. A repeat of the same payment returns the donation already made, so the donor sees their confirmation instead of a second charge.
- If a different person tries to pay for a card that's already paid for, they get a clear message and are not charged.
- A donor whose card is declined can still try another payment method.

## What's not fixed: existing duplicates

This change does **not** touch past donations or past charges. Donors who were already charged twice are still charged twice, and both donations are still in our records (and in campaign totals).

Finding them is straightforward: they're cards with more than one paid donation. Engineering can pull a list (card, donor, amounts, Stripe payment IDs) whenever it's useful.

**Decisions for you:**

1. **Refunds:** refund the duplicate charges proactively, or only when donors contact us?
2. **Donor comms:** do we contact affected donors, and with what message?
3. **Campaign totals:** remove the duplicate donations from totals once refunded? (Campaigns may have shared totals publicly.)

Once you've decided, engineering can do the cleanup.

## Related, for awareness

Campaign totals currently count every donation, including about 750 "pending" and 1,500 "failed" ones from before the current checkout that have no payment attached. So totals are overstated even apart from the duplicates. That's unrelated to the double charges and isn't changed by this fix, but it's worth knowing before anyone quotes a total.
