import { render, screen } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { http, HttpResponse } from 'msw';
import { describe, expect, it, vi } from 'vitest';
import { server } from '../../test/server';
import type { Card } from '../../types/models';
import { initialState } from '../state';
import { CardStep } from './CardStep';

describe('CardStep', () => {
  it('shows validation errors instead of submitting an incomplete card', async () => {
    const onSaved = vi.fn();
    render(<CardStep cardId={null} initialValues={initialState.cardDraft} onSaved={onSaved} />);

    await userEvent.type(screen.getByLabelText('Recipient’s email'), 'not-an-email');
    await userEvent.click(screen.getByRole('button', { name: 'Next: choose a campaign' }));

    expect(screen.getByText('Enter the recipient’s name.')).toBeInTheDocument();
    expect(screen.getByText(/Enter a valid email address/)).toBeInTheDocument();
    expect(screen.getByText('Write a short message for the card.')).toBeInTheDocument();
    expect(onSaved).not.toHaveBeenCalled();
  });

  it('creates the card and hands it back', async () => {
    server.use(
      http.post('/api/cards', async ({ request }) => {
        const body = (await request.json()) as Record<string, unknown>;
        return HttpResponse.json({ ...body, id: 42 } as unknown as Card, { status: 201 });
      }),
    );
    const onSaved = vi.fn();
    render(<CardStep cardId={null} initialValues={initialState.cardDraft} onSaved={onSaved} />);

    await userEvent.type(screen.getByLabelText('Recipient’s name'), 'Maya');
    await userEvent.type(screen.getByLabelText('Recipient’s email'), 'maya@example.com');
    await userEvent.type(screen.getByLabelText('Message'), 'Happy birthday!');
    await userEvent.type(screen.getByLabelText('Your name'), 'Jo');
    await userEvent.click(screen.getByRole('button', { name: 'Next: choose a campaign' }));

    await vi.waitFor(() => expect(onSaved).toHaveBeenCalledOnce());
    expect(onSaved.mock.calls[0]?.[0]).toMatchObject({ id: 42, recipient_name: 'Maya' });
  });
});
