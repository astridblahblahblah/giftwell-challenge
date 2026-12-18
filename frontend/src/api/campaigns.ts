import type { Campaign } from '../types/models';
import { apiRequest } from './client';

export function listCampaigns(signal?: AbortSignal): Promise<Campaign[]> {
  return apiRequest<Campaign[]>('/campaigns', { signal });
}

export function getCampaign(slug: string, signal?: AbortSignal): Promise<Campaign> {
  return apiRequest<Campaign>(`/campaigns/${encodeURIComponent(slug)}`, {
    query: { include: 'organisation' },
    signal,
  });
}
