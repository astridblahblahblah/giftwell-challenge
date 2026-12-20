import { getCard } from '../api/cards';
import { CardPreview } from '../components/CardPreview';
import Button from '../components/legacy/Button';
import { formatMoney } from '../lib/money';
import { useRequest } from '../lib/useRequest';
import type { Campaign, Donation } from '../types/models';
import { StepLayout } from './StepLayout';
import styles from './SuccessScreen.module.css';

interface SuccessScreenProps {
  cardId: number;
  campaign: Campaign;
  donation: Donation;
  onRestart: () => void;
}

export function SuccessScreen({ cardId, campaign, donation, onRestart }: SuccessScreenProps) {
  const card = useRequest(`card-${cardId}-sent`, (signal) =>
    getCard(cardId, { includeDonation: true, signal }),
  );
  const paid = card.data?.donation ?? donation;
  // The connection to the payment provider dropped before it confirmed the charge.
  // The server settles it from the provider's record and sends the card then.
  const confirming = paid.status === 'pending';
  const recipient = card.data ? (
    <>
      <strong>{card.data.recipient_name}</strong> at {card.data.recipient_email}
    </>
  ) : (
    'the recipient'
  );

  return (
    <StepLayout
      title={
        confirming
          ? 'Thank you! We’re confirming your payment'
          : 'Thank you! Your card is on its way'
      }
      description={
        confirming ? (
          <>
            Your payment is taking a little longer to confirm. You don’t need to pay again: we’ll
            email your card to {recipient} as soon as it’s through.
          </>
        ) : (
          <>We’re emailing your card to {recipient}.</>
        )
      }
      actions={<Button variant="primary" onPress={onRestart} label="Send another card" />}
    >
      {card.data ? (
        <div className={styles.preview}>
          <CardPreview
            design={card.data.design}
            recipientName={card.data.recipient_name}
            message={card.data.message}
            senderName={card.data.sender_name}
          />
        </div>
      ) : null}

      <dl className={styles.receipt}>
        <div>
          <dt>Campaign</dt>
          <dd>{campaign.title}</dd>
        </div>
        <div>
          <dt>Donation</dt>
          <dd>{formatMoney(paid.amount)}</dd>
        </div>
        <div>
          <dt>Tip</dt>
          <dd>{formatMoney(paid.tip_amount)}</dd>
        </div>
        <div className={styles.total}>
          <dt>{confirming ? 'Total' : 'Total paid'}</dt>
          <dd>{formatMoney(paid.total)}</dd>
        </div>
      </dl>
      <p className={styles.note}>Save or print this page as a record of your donation.</p>
    </StepLayout>
  );
}
