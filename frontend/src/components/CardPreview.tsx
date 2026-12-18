import { DESIGN_LABELS } from '../lib/designs';
import type { CardDesign } from '../types/models';
import styles from './CardPreview.module.css';

interface CardPreviewProps {
  design: CardDesign;
  recipientName: string;
  message: string;
  senderName: string;
  compact?: boolean;
}

export function CardPreview({
  design,
  recipientName,
  message,
  senderName,
  compact = false,
}: CardPreviewProps) {
  const className = [styles.card, styles[design], compact && styles.compact]
    .filter(Boolean)
    .join(' ');

  return (
    <figure className={className} aria-label={`${DESIGN_LABELS[design]} card preview`}>
      <div className={styles.art} aria-hidden="true" />
      <div className={styles.inside}>
        <p className={styles.greeting}>Dear {recipientName.trim() || 'friend'},</p>
        <p className={styles.message}>{message.trim() || 'Your message will appear here.'}</p>
        <p className={styles.signoff}>From {senderName.trim() || 'you'}</p>
      </div>
    </figure>
  );
}
