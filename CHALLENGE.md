# Giftwell take-home challenge

Thanks for taking the time to do this. Here's everything you need.

## Context

Giftwell is a small micro-app Chuffed is trialling: donate to a campaign on someone's behalf and send them a card. It was built quickly to test demand. It's now getting real traffic, and support has raised some tickets.

The [README](README.md) explains how to run it and how it fits together.

## Your task

Pick up the tickets below as if you'd just joined the team. Tickets 1 and 2 are the core of the challenge. Ticket 3 is a stretch goal, so only start it if you have time.

### Ticket 1: "I was charged twice."

From support:

> Donor says the Pay button spun for ages, so they clicked it again. Their bank shows two charges of $55, and we have two donations in the system.

We've had a handful of these.

### Ticket 2: "I was charged but the card never arrived."

From support:

> Donor was charged (it's in Stripe) but we have no donation record and the recipient never got their card.

Separately, during last week's email provider outage, several donors reported errors at checkout and some were charged more than once.

### Ticket 3 (stretch): "Let recipients view their card online."

Recipients have asked to see their card in the browser, and campaigns want to share them. Add a link in the card email that opens the card in the app.

## Time

Aim for around 3 hours on tickets 1 and 2. Please don't spend more than 4 hours in total. We'd rather see good judgement on a smaller scope than everything half-done.

## Other things you notice

You'll probably spot other problems in the codebase. Note them in `SUBMISSION.md`. You don't need to fix them, but tell us how you'd prioritise them.

## AI

Use whatever AI tools you normally would. We use Claude Code daily. Please include the prompts you used (or an export of your sessions) in `PROMPTS.md`. You're accountable for every line, the same as in a real PR.

## Constraints

- Treat `backend/packages/stripe-faker` as a third-party SDK: read it, don't change it.
- Keep CI green.

## Submitting

Work on a branch and open a PR against `main` in your copy of the repo. The PR description should summarise the change. Fill in `SUBMISSION.md`. Then share access with us.

We'll go through your PR together in a follow-up conversation.
