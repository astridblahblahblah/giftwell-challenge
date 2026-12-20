import { render, screen } from '@testing-library/react';
import { http, HttpResponse } from 'msw';
import { describe, expect, it, vi } from 'vitest';
import { server } from '../test/server';
import type { Campaign, Card, Donation } from '../types/models';
import { SuccessScreen } from './SuccessScreen';

const campaign = { id: 7, title: 'Clean Rivers' } as Campaign;

const card = {
  id: 42,
  recipient_name: 'Maya',
  recipient_email: 'maya@example.com',
  design: 'botanical',
  message: 'Happy birthday!',
  sender_name: 'Jo',
  donation: null,
} as Card;

function donation(status: Donation['status']): Donation {
  return {
    id: 1,
    status,
    amount: 50,
    tip_amount: 5,
    total: 55,
    donor_email: 'jo@example.com',
  } as Donation;
}

describe('SuccessScreen', () => {
  it('says the card is on its way once paid', async () => {
    server.use(http.get('/api/cards/42', () => HttpResponse.json(card)));

    render(
      <SuccessScreen
        cardId={42}
        campaign={campaign}
        donation={donation('paid')}
        onRestart={vi.fn()}
      />,
    );

    expect(screen.getByText('Thank you! Your card is on its way')).toBeInTheDocument();
    expect(await screen.findByText('Maya')).toBeInTheDocument();
    // Nothing sends a receipt yet, so the page mustn't say one was sent.
    expect(screen.queryByText(/receipt/i)).not.toBeInTheDocument();
  });

  // Ticket 2: the connection to Stripe dropped, so the payment isn't confirmed yet.
  it('tells the donor not to pay again while the payment is being confirmed', () => {
    server.use(http.get('/api/cards/42', () => HttpResponse.json(card)));

    render(
      <SuccessScreen
        cardId={42}
        campaign={campaign}
        donation={donation('pending')}
        onRestart={vi.fn()}
      />,
    );

    expect(screen.getByText('Thank you! We’re confirming your payment')).toBeInTheDocument();
    expect(screen.getByText(/You don’t need to pay again/)).toBeInTheDocument();
  });
});
