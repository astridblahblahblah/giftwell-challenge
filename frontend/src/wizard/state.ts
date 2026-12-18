import { DEFAULT_TIP_PERCENTAGE, type TipPercentage } from '../lib/money';
import type { Campaign, Card, CardInput, Donation } from '../types/models';

export const STEPS = [
  { id: 'card', label: 'Card' },
  { id: 'campaign', label: 'Campaign' },
  { id: 'donation', label: 'Donation' },
  { id: 'summary', label: 'Summary' },
] as const;

export type StepId = (typeof STEPS)[number]['id'];

export interface DonationDraft {
  amount: number | null;
  tipPercentage: TipPercentage;
  donorName: string;
  donorEmail: string;
}

export interface WizardState {
  step: StepId | 'success';
  cardDraft: CardInput;
  cardId: number | null;
  campaign: Campaign | null;
  donation: DonationDraft;
  completedDonation: Donation | null;
}

export type WizardAction =
  | { type: 'cardSaved'; card: Card }
  | { type: 'campaignChosen'; campaign: Campaign }
  | { type: 'donationChosen'; donation: DonationDraft }
  | { type: 'paid'; donation: Donation }
  | { type: 'back' }
  | { type: 'goTo'; step: StepId }
  | { type: 'restart' };

export const initialState: WizardState = {
  step: 'card',
  cardDraft: {
    recipient_name: '',
    recipient_email: '',
    design: 'confetti',
    message: '',
    sender_name: '',
    sender_email: '',
  },
  cardId: null,
  campaign: null,
  donation: {
    amount: null,
    tipPercentage: DEFAULT_TIP_PERCENTAGE,
    donorName: '',
    donorEmail: '',
  },
  completedDonation: null,
};

export function stepIndex(step: StepId): number {
  return STEPS.findIndex((candidate) => candidate.id === step);
}

/** The furthest step the user may jump to, given what they've completed. */
export function furthestReachableStep(state: WizardState): StepId {
  if (state.cardId === null) return 'card';
  if (state.campaign === null) return 'campaign';
  if (state.donation.amount === null) return 'donation';
  return 'summary';
}

export function wizardReducer(state: WizardState, action: WizardAction): WizardState {
  switch (action.type) {
    case 'cardSaved': {
      const { card } = action;
      return {
        ...state,
        step: 'campaign',
        cardId: card.id,
        cardDraft: {
          recipient_name: card.recipient_name,
          recipient_email: card.recipient_email,
          design: card.design,
          message: card.message,
          sender_name: card.sender_name,
          sender_email: card.sender_email ?? '',
        },
        donation: {
          ...state.donation,
          donorName: state.donation.donorName || card.sender_name,
          donorEmail: state.donation.donorEmail || (card.sender_email ?? ''),
        },
      };
    }

    case 'campaignChosen':
      return { ...state, step: 'donation', campaign: action.campaign };

    case 'donationChosen':
      return { ...state, step: 'summary', donation: action.donation };

    case 'paid':
      return { ...state, step: 'success', completedDonation: action.donation };

    case 'back': {
      if (state.step === 'success') return state;
      const previous = STEPS[stepIndex(state.step) - 1];
      return previous ? { ...state, step: previous.id } : state;
    }

    case 'goTo':
      if (state.step === 'success') return state;
      return stepIndex(action.step) <= stepIndex(furthestReachableStep(state))
        ? { ...state, step: action.step }
        : state;

    case 'restart':
      return initialState;
  }
}
