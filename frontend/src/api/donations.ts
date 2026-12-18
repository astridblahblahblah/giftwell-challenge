import type { Donation, DonationInput } from '../types/models';
import { apiRequest } from './client';

export function createDonation(input: DonationInput): Promise<Donation> {
  return apiRequest<Donation>('/donations', { method: 'POST', body: input });
}
