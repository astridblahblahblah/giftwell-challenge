import { getSharedCard } from '../api/cards';
import { CardPreview } from '../components/CardPreview';
import { InlineError } from '../components/InlineError';
import Button from '../components/legacy/Button';
import { useRequest } from '../lib/useRequest';
import { StepLayout } from '../wizard/StepLayout';
import styles from './SharedCardPage.module.css';

/** Matches the path of a card's share link, e.g. /cards/AbC123… */
export const SHARED_CARD_PATH = /^\/cards\/([A-Za-z0-9]{40})\/?$/;

interface SharedCardPageProps {
  token: string;
}

/** A card opened from the link in its email, or shared on by the recipient. */
export function SharedCardPage({ token }: SharedCardPageProps) {
  const card = useRequest(`shared-card-${token}`, (signal) => getSharedCard(token, { signal }));

  if (card.status === 'error') {
    return (
      <StepLayout title="We couldn’t find this card">
        <InlineError message="The link may be incomplete. Check it matches the one in the email." />
      </StepLayout>
    );
  }

  if (!card.data) {
    return <p className={styles.muted}>Loading the card…</p>;
  }

  const { campaign } = card.data;

  return (
    <StepLayout
      title={`A card for ${card.data.recipient_name}`}
      description={
        <>
          {card.data.sender_name} gave to <strong>{campaign.title}</strong> in{' '}
          {card.data.recipient_name}’s name.
        </>
      }
      actions={<Button variant="primary" href="/" label="Send your own card" />}
    >
      <div className={styles.card}>
        <CardPreview
          design={card.data.design}
          recipientName={card.data.recipient_name}
          message={card.data.message}
          senderName={card.data.sender_name}
        />
      </div>
      <section className={styles.campaign} aria-labelledby="shared-campaign">
        <h3 id="shared-campaign">{campaign.title}</h3>
        <p className={styles.muted}>by {campaign.organisation_name}</p>
        <p>{campaign.summary}</p>
      </section>
    </StepLayout>
  );
}
