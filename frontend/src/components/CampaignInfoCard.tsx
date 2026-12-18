import { formatMoneyShort, percentOfGoal } from '../lib/money';
import type { Campaign } from '../types/models';
import styles from './CampaignInfoCard.module.css';
import { ProgressBar } from './ProgressBar';

interface CampaignInfoCardProps {
  campaign: Campaign;
}

export function CampaignInfoCard({ campaign }: CampaignInfoCardProps) {
  const percent = percentOfGoal(campaign.total_raised, campaign.goal_amount);
  const organiser = campaign.organisation?.name ?? campaign.organisation_name;

  // TODO: show the campaign's hero image once organisations can upload one.
  return (
    <article className={styles.card} style={{ borderTopColor: campaign.accent_colour }}>
      <header>
        <h3 className={styles.title}>{campaign.title}</h3>
        <p className={styles.organiser}>by {organiser}</p>
      </header>
      <p className={styles.summary}>{campaign.summary}</p>
      <div className={styles.progress}>
        <ProgressBar
          value={percent}
          label={`${percent}% of goal raised`}
          colour={campaign.accent_colour}
        />
        <p className={styles.figures}>
          <strong>{formatMoneyShort(Math.round(campaign.total_raised))}</strong> raised of{' '}
          {formatMoneyShort(campaign.goal_amount)} goal
          <span className={styles.percent}>{percent}%</span>
        </p>
      </div>
    </article>
  );
}
