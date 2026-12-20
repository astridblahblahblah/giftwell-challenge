import type { Card, CardInput, SharedCard } from '../types/models';
import { apiRequest } from './client';

export function createCard(input: CardInput): Promise<Card> {
  return apiRequest<Card>('/cards', { method: 'POST', body: input });
}

export function updateCard(id: number, input: CardInput): Promise<Card> {
  return apiRequest<Card>(`/cards/${id}`, { method: 'PATCH', body: input });
}

export function getCard(
  id: number,
  options: { includeDonation?: boolean; signal?: AbortSignal } = {},
): Promise<Card> {
  return apiRequest<Card>(`/cards/${id}`, {
    query: { include: options.includeDonation ? 'donation' : undefined },
    signal: options.signal,
  });
}

export function getSharedCard(
  token: string,
  options: { signal?: AbortSignal } = {},
): Promise<SharedCard> {
  return apiRequest<SharedCard>(`/shared-cards/${encodeURIComponent(token)}`, {
    signal: options.signal,
  });
}
