// TODO: make currency configurable per campaign if we launch outside Australia.
export const CURRENCY = 'AUD';

export const PRESET_AMOUNTS = [10, 25, 50, 100] as const;

export const TIP_PERCENTAGES = [0, 5, 10, 15] as const;

export type TipPercentage = (typeof TIP_PERCENTAGES)[number];

export const DEFAULT_TIP_PERCENTAGE: TipPercentage = 10;

export const MIN_DONATION = 1;

export const MAX_DONATION = 10_000;

const currencyFormatter = new Intl.NumberFormat('en-AU', {
  style: 'currency',
  currency: CURRENCY,
});

const wholeCurrencyFormatter = new Intl.NumberFormat('en-AU', {
  style: 'currency',
  currency: CURRENCY,
  minimumFractionDigits: 0,
  maximumFractionDigits: 0,
});

/** Formats an amount in dollars, e.g. 1234.5 → "$1,234.50". */
export function formatMoney(amount: number): string {
  return currencyFormatter.format(amount);
}

/** Formats whole-dollar amounts without cents, e.g. 25 → "$25". Falls back to cents when needed. */
export function formatMoneyShort(amount: number): string {
  return Number.isInteger(amount) ? wholeCurrencyFormatter.format(amount) : formatMoney(amount);
}

/** The platform tip for a donation, rounded to the nearest cent. */
export function calculateTip(amount: number, percentage: number): number {
  return Math.round(amount * percentage) / 100;
}

export function calculateTotal(amount: number, tip: number): number {
  return amount + tip;
}

/**
 * Parses a dollar amount typed by the user. Accepts "25", "25.5", "$25.50" and "1,000".
 * Returns null for anything that isn't a positive amount with at most two decimal places.
 */
export function parseAmount(input: string): number | null {
  const cleaned = input.trim().replace(/^\$/, '').replaceAll(',', '');

  if (!/^\d+(\.\d{1,2})?$/.test(cleaned)) {
    return null;
  }

  const amount = Number(cleaned);

  return amount > 0 ? amount : null;
}

/** How far a campaign is towards its goal, as a whole percentage from 0 to 100. */
export function percentOfGoal(raised: number, goal: number): number {
  if (goal <= 0) {
    return 0;
  }

  return Math.min(100, Math.max(0, Math.floor((raised / goal) * 100)));
}
