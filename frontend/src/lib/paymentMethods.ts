/** Test payment methods understood by the payment simulator. */
export const PAYMENT_METHODS = [
  { token: 'tok_visa', label: 'Visa (succeeds)' },
  { token: 'tok_slow', label: 'Visa (slow network)' },
  { token: 'tok_chargeDeclined', label: 'Declined card' },
  { token: 'tok_timeout_after_charge', label: 'Connection drops after charge' },
  { token: 'tok_server_error', label: 'Processor error' },
] as const;

export type PaymentMethodToken = (typeof PAYMENT_METHODS)[number]['token'];

export const DEFAULT_PAYMENT_METHOD: PaymentMethodToken = 'tok_visa';
