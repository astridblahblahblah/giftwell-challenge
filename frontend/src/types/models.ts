export type Timestamp = string;

export interface Organisation {
  id: number;
  name: string;
  slug: string;
  created_at: Timestamp;
  updated_at: Timestamp;
}

export type CampaignStatus = 'active' | 'closed';

export interface Campaign {
  id: number;
  organisation_id: number;
  slug: string;
  title: string;
  summary: string;
  goal_amount: number;
  status: CampaignStatus;
  accent_colour: string;
  total_raised: number;
  organisation_name: string;
  organisation?: Organisation;
  created_at: Timestamp;
  updated_at: Timestamp;
}

export const CARD_DESIGNS = ['confetti', 'botanical', 'sunrise', 'minimal'] as const;

export type CardDesign = (typeof CARD_DESIGNS)[number];

export interface Card {
  id: number;
  recipient_name: string;
  recipient_email: string;
  design: CardDesign;
  message: string;
  sender_name: string;
  sender_email: string | null;
  donation_id: number | null;
  sent_at: Timestamp | null;
  donation?: Donation | null;
  created_at: Timestamp;
  updated_at: Timestamp;
}

export type DonationStatus = 'pending' | 'paid' | 'failed';

export interface Donation {
  id: number;
  campaign_id: number;
  card_id: number;
  donor_name: string;
  donor_email: string;
  amount: number;
  tip_amount: number;
  total: number;
  currency: 'AUD';
  status: DonationStatus;
  stripe_payment_intent_id: string | null;
  campaign?: Campaign;
  created_at: Timestamp;
  updated_at: Timestamp;
}

export interface CardInput {
  recipient_name: string;
  recipient_email: string;
  design: CardDesign;
  message: string;
  sender_name: string;
  sender_email?: string | null;
}

export interface DonationInput {
  card_id: number;
  campaign_id: number;
  amount: number;
  tip_amount: number;
  total: number;
  donor_name: string;
  donor_email: string;
  payment_method: string;
}

/** The public view of a card, from its share link. Only what the card shows. */
export interface SharedCard {
  recipient_name: string;
  sender_name: string;
  design: CardDesign;
  message: string;
  sent_at: Timestamp | null;
  campaign: Pick<Campaign, 'slug' | 'title' | 'summary' | 'organisation_name' | 'accent_colour'>;
}
