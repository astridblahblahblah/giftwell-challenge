import { render, screen } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { http, HttpResponse } from 'msw';
import { describe, expect, it, vi } from 'vitest';
import { server } from '../../test/server';
import type { Campaign, Card, Donation } from '../../types/models';
import { SummaryStep } from './SummaryStep';

const campaign = {
  id: 7,
  title: 'Clean Rivers',
  organisation_name: 'River Trust',
} as Campaign;

const card = {
  id: 42,
  recipient_name: 'Maya',
  recipient_email: 'maya@example.com',
  design: 'botanical',
  message: 'Happy birthday!',
  sender_name: 'Jo',
  sender_email: null,
} as Card;

describe('SummaryStep', () => {
  // Ticket 1: "the Pay button spun for ages, so they clicked it again".
  it('sends one payment when Pay is clicked again while the first is still processing', async () => {
    let posts = 0;
    let releasePayment: () => void = () => {};
    const paymentHeld = new Promise<void>((resolve) => {
      releasePayment = resolve;
    });

    server.use(
      http.get('/api/cards/42', () => HttpResponse.json(card)),
      http.post('/api/donations', async () => {
        posts += 1;
        await paymentHeld;
        return HttpResponse.json({ id: 1, status: 'paid' } as Donation, { status: 201 });
      }),
    );

    const onPaid = vi.fn();
    render(
      <SummaryStep
        cardId={42}
        campaign={campaign}
        donation={{
          amount: 50,
          tipPercentage: 10,
          donorName: 'Jo',
          donorEmail: 'jo@example.com',
        }}
        onBack={vi.fn()}
        onEdit={vi.fn()}
        onPaid={onPaid}
      />,
    );

    await userEvent.click(screen.getByRole('button', { name: /^Pay / }));
    const processing = await screen.findByRole('button', { name: 'Processing payment…' });

    // Past the button's 300ms double-click window, the spinner is still going.
    await new Promise((resolve) => setTimeout(resolve, 400));
    await userEvent.click(processing);

    releasePayment();
    await vi.waitFor(() => expect(onPaid).toHaveBeenCalled());
    expect(posts).toBe(1);
  });
});
