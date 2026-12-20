import { render, screen } from '@testing-library/react';
import { http, HttpResponse } from 'msw';
import { describe, expect, it } from 'vitest';
import { server } from '../test/server';
import type { SharedCard } from '../types/models';
import { SHARED_CARD_PATH, SharedCardPage } from './SharedCardPage';

const token = 'a'.repeat(40);

const card: SharedCard = {
  recipient_name: 'Maya',
  sender_name: 'Jo',
  design: 'botanical',
  message: 'Happy birthday!',
  sent_at: '2026-12-20T10:00:00Z',
  campaign: {
    slug: 'clean-rivers',
    title: 'Clean Rivers',
    summary: 'Restoring the river.',
    organisation_name: 'River Trust',
    accent_colour: '#2f7d6d',
  },
};

describe('SharedCardPage', () => {
  // Ticket 3: recipients open their card from the link in the email.
  it('shows the card from its share link', async () => {
    server.use(http.get(`/api/shared-cards/${token}`, () => HttpResponse.json(card)));

    render(<SharedCardPage token={token} />);

    expect(await screen.findByText('A card for Maya')).toBeInTheDocument();
    expect(screen.getByText('Happy birthday!')).toBeInTheDocument();
    expect(screen.getByRole('heading', { name: 'Clean Rivers' })).toBeInTheDocument();
  });

  it('says so when the link does not match a card', async () => {
    server.use(
      http.get(`/api/shared-cards/${token}`, () =>
        HttpResponse.json({ message: 'Not Found' }, { status: 404 }),
      ),
    );

    render(<SharedCardPage token={token} />);

    expect(await screen.findByText('We couldn’t find this card')).toBeInTheDocument();
  });

  it('only treats full share links as card pages', () => {
    expect(SHARED_CARD_PATH.exec(`/cards/${token}`)?.[1]).toBe(token);
    expect(SHARED_CARD_PATH.test('/cards/42')).toBe(false);
    expect(SHARED_CARD_PATH.test('/')).toBe(false);
  });
});
