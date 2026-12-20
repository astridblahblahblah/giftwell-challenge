import { useId, useRef, useState } from 'react';
import { ApiError } from '../../api/client';
import { getCard } from '../../api/cards';
import { createDonation } from '../../api/donations';
import { CardPreview } from '../../components/CardPreview';
import { InlineError } from '../../components/InlineError';
import Button from '../../components/legacy/Button';
import { calculateTip, calculateTotal, formatMoney } from '../../lib/money';
import {
  DEFAULT_PAYMENT_METHOD,
  PAYMENT_METHODS,
  type PaymentMethodToken,
} from '../../lib/paymentMethods';
import { useRequest } from '../../lib/useRequest';
import type { Campaign, Donation, DonationInput } from '../../types/models';
import type { DonationDraft, StepId } from '../state';
import { StepLayout } from '../StepLayout';
import styles from './SummaryStep.module.css';

interface SummaryStepProps {
  cardId: number;
  campaign: Campaign;
  donation: DonationDraft & { amount: number };
  onBack: () => void;
  onEdit: (step: StepId) => void;
  onPaid: (donation: Donation) => void;
}

export function SummaryStep({
  cardId,
  campaign,
  donation,
  onBack,
  onEdit,
  onPaid,
}: SummaryStepProps) {
  const methodId = useId();
  const card = useRequest(`card-${cardId}`, (signal) => getCard(cardId, { signal }));
  const [paymentMethod, setPaymentMethod] = useState<PaymentMethodToken>(DEFAULT_PAYMENT_METHOD);
  const [paying, setPaying] = useState(false);
  const [payError, setPayError] = useState<string | null>(null);
  const [lastPayload, setLastPayload] = useState<DonationInput | null>(null);
  // The Pay button stays clickable while it spins (so screen readers keep focus on it),
  // so guard here: only one payment request may be in flight at a time.
  const inFlight = useRef(false);

  const tip = calculateTip(donation.amount, donation.tipPercentage);
  const total = calculateTotal(donation.amount, tip);

  async function submit(payload: DonationInput) {
    if (inFlight.current) return;
    inFlight.current = true;

    setLastPayload(payload);
    setPaying(true);
    setPayError(null);

    try {
      onPaid(await createDonation(payload));
    } catch (error) {
      setPayError(
        error instanceof ApiError
          ? error.message
          : 'Your payment didn’t go through. Please try again.',
      );
    } finally {
      inFlight.current = false;
      setPaying(false);
    }
  }

  function pay() {
    void submit({
      card_id: cardId,
      campaign_id: campaign.id,
      amount: donation.amount,
      tip_amount: tip,
      total,
      donor_name: donation.donorName,
      donor_email: donation.donorEmail,
      payment_method: paymentMethod,
    });
  }

  return (
    <StepLayout
      title="Review and pay"
      description="Check everything looks right. We’ll email the card as soon as your payment goes through."
      actions={<Button variant="ghost" onClick={onBack} disabled={paying} label="Back" />}
    >
      <section className={styles.section} aria-labelledby="summary-card">
        <div className={styles.sectionHeader}>
          <h3 id="summary-card">Card</h3>
          <Button variant="link" size="sm" onClick={() => onEdit('card')} label="Edit card" />
        </div>
        {card.status === 'error' ? (
          <InlineError message={card.error} onRetry={card.retry} />
        ) : card.data ? (
          <div className={styles.cardSummary}>
            <CardPreview
              compact
              design={card.data.design}
              recipientName={card.data.recipient_name}
              message={card.data.message}
              senderName={card.data.sender_name}
            />
            <p className={styles.muted}>
              To {card.data.recipient_name} ({card.data.recipient_email})
            </p>
          </div>
        ) : (
          <p className={styles.muted}>Loading your card…</p>
        )}
      </section>

      <section className={styles.section} aria-labelledby="summary-campaign">
        <div className={styles.sectionHeader}>
          <h3 id="summary-campaign">Campaign</h3>
          <Button
            variant="link"
            size="sm"
            onClick={() => onEdit('campaign')}
            label="Change campaign"
          />
        </div>
        <p className={styles.campaign}>
          <strong>{campaign.title}</strong>
          <span className={styles.muted}> by {campaign.organisation_name}</span>
        </p>
      </section>

      <section className={styles.section} aria-labelledby="summary-payment">
        <div className={styles.sectionHeader}>
          <h3 id="summary-payment">Payment</h3>
          <Button variant="link" size="sm" onClick={() => onEdit('donation')} label="Edit amount" />
        </div>
        <dl className={styles.amounts}>
          <div>
            <dt>Donation</dt>
            <dd>{formatMoney(donation.amount)}</dd>
          </div>
          <div>
            <dt>Tip ({donation.tipPercentage}%)</dt>
            <dd>{formatMoney(tip)}</dd>
          </div>
          <div className={styles.total}>
            <dt>Total</dt>
            <dd>{formatMoney(total)}</dd>
          </div>
        </dl>

        <div className={styles.method}>
          <label htmlFor={methodId}>Simulated payment method</label>
          <select
            id={methodId}
            value={paymentMethod}
            onChange={(event) => setPaymentMethod(event.target.value as PaymentMethodToken)}
          >
            {PAYMENT_METHODS.map((method) => (
              <option key={method.token} value={method.token}>
                {method.label}
              </option>
            ))}
          </select>
        </div>

        {payError && lastPayload ? (
          <InlineError message={payError} onRetry={() => void submit(lastPayload)} />
        ) : null}

        <Button
          variant="primary"
          size="lg"
          block
          isLoading={paying}
          aria-disabled={paying || undefined}
          loadingText="Processing payment…"
          preventDoubleClick
          onClick={pay}
          label={`Pay ${formatMoney(total)}`}
          trackEvent="checkout_pay_clicked"
        />
      </section>
    </StepLayout>
  );
}
