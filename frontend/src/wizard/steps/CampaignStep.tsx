import { useId, useState } from 'react';
import { getCampaign, listCampaigns } from '../../api/campaigns';
import { CampaignInfoCard } from '../../components/CampaignInfoCard';
import { InlineError } from '../../components/InlineError';
import Button from '../../components/legacy/Button';
import { useRequest } from '../../lib/useRequest';
import type { Campaign } from '../../types/models';
import { StepLayout } from '../StepLayout';
import styles from './CampaignStep.module.css';

interface CampaignStepProps {
  initialCampaign: Campaign | null;
  onBack: () => void;
  onChosen: (campaign: Campaign) => void;
}

export function CampaignStep({ initialCampaign, onBack, onChosen }: CampaignStepProps) {
  const selectId = useId();
  const [slug, setSlug] = useState<string>(initialCampaign?.slug ?? '');
  const [showRequired, setShowRequired] = useState(false);

  const campaigns = useRequest('campaigns', listCampaigns);
  const selected = useRequest(slug || null, (signal) => getCampaign(slug, signal));

  const campaign = selected.status === 'success' ? selected.data : null;

  function handleNext() {
    if (campaign) {
      onChosen(campaign);
    } else {
      setShowRequired(true);
    }
  }

  return (
    <StepLayout
      title="Choose a campaign"
      description="Your donation goes to this campaign, and we’ll mention it on the card."
      actions={
        <>
          <Button color="grey" onPress={onBack} label="Back" />
          <Button variant="primary" isDisabled={selected.status === 'loading'} onClick={handleNext}>
            Next: your donation
          </Button>
        </>
      }
    >
      {campaigns.status === 'error' ? (
        <InlineError message={campaigns.error} onRetry={campaigns.retry} />
      ) : (
        <div className={styles.field}>
          <label htmlFor={selectId} className={styles.label}>
            Campaign
          </label>
          <select
            id={selectId}
            className={styles.select}
            value={slug}
            disabled={campaigns.status !== 'success'}
            aria-describedby={showRequired && !slug ? `${selectId}-error` : undefined}
            aria-invalid={showRequired && !slug ? true : undefined}
            onChange={(event) => {
              setSlug(event.target.value);
              setShowRequired(false);
            }}
          >
            <option value="">
              {campaigns.status === 'success' ? 'Select a campaign…' : 'Loading campaigns…'}
            </option>
            {campaigns.data?.map((option) => (
              <option key={option.id} value={option.slug}>
                {option.title} ({option.organisation_name})
              </option>
            ))}
          </select>
          {showRequired && !slug ? (
            <p id={`${selectId}-error`} className={styles.error}>
              Choose a campaign to continue.
            </p>
          ) : null}
        </div>
      )}

      <div aria-live="polite" aria-busy={selected.status === 'loading'}>
        {selected.status === 'loading' ? <p className={styles.loading}>Loading campaign…</p> : null}
        {selected.status === 'error' ? (
          <InlineError message={selected.error} onRetry={selected.retry} />
        ) : null}
        {campaign ? <CampaignInfoCard campaign={campaign} /> : null}
      </div>
    </StepLayout>
  );
}
