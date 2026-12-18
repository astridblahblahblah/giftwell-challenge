import { useEffect, useReducer, useRef } from 'react';
import { StepIndicator } from './StepIndicator';
import { SuccessScreen } from './SuccessScreen';
import { CampaignStep } from './steps/CampaignStep';
import { CardStep } from './steps/CardStep';
import { DonationStep } from './steps/DonationStep';
import { SummaryStep } from './steps/SummaryStep';
import { furthestReachableStep, initialState, wizardReducer } from './state';
import styles from './Wizard.module.css';

export function Wizard() {
  const [state, dispatch] = useReducer(wizardReducer, initialState);
  const containerRef = useRef<HTMLDivElement>(null);
  const hasMounted = useRef(false);

  useEffect(() => {
    if (!hasMounted.current) {
      hasMounted.current = true;
      return;
    }

    containerRef.current?.querySelector<HTMLElement>('[data-step-heading]')?.focus();
    window.scrollTo({ top: 0 });
  }, [state.step]);

  return (
    <div className={styles.wizard} ref={containerRef}>
      {state.step !== 'success' ? (
        <StepIndicator
          current={state.step}
          furthest={furthestReachableStep(state)}
          onSelect={(step) => dispatch({ type: 'goTo', step })}
        />
      ) : null}

      {state.step === 'card' ? (
        <CardStep
          cardId={state.cardId}
          initialValues={state.cardDraft}
          onSaved={(card) => dispatch({ type: 'cardSaved', card })}
        />
      ) : state.step === 'campaign' ? (
        <CampaignStep
          initialCampaign={state.campaign}
          onBack={() => dispatch({ type: 'back' })}
          onChosen={(campaign) => dispatch({ type: 'campaignChosen', campaign })}
        />
      ) : state.step === 'donation' && state.campaign ? (
        <DonationStep
          campaign={state.campaign}
          initialValues={state.donation}
          onBack={() => dispatch({ type: 'back' })}
          onChosen={(donation) => dispatch({ type: 'donationChosen', donation })}
        />
      ) : state.step === 'summary' &&
        state.cardId !== null &&
        state.campaign &&
        state.donation.amount !== null ? (
        <SummaryStep
          cardId={state.cardId}
          campaign={state.campaign}
          donation={{ ...state.donation, amount: state.donation.amount }}
          onBack={() => dispatch({ type: 'back' })}
          onEdit={(step) => dispatch({ type: 'goTo', step })}
          onPaid={(donation) => dispatch({ type: 'paid', donation })}
        />
      ) : state.step === 'success' &&
        state.cardId !== null &&
        state.campaign &&
        state.completedDonation ? (
        <SuccessScreen
          cardId={state.cardId}
          campaign={state.campaign}
          donation={state.completedDonation}
          onRestart={() => dispatch({ type: 'restart' })}
        />
      ) : null}
    </div>
  );
}
