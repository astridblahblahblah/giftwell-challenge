import { STEPS, stepIndex, type StepId } from './state';
import styles from './StepIndicator.module.css';

interface StepIndicatorProps {
  current: StepId;
  furthest: StepId;
  onSelect: (step: StepId) => void;
}

export function StepIndicator({ current, furthest, onSelect }: StepIndicatorProps) {
  const currentIndex = stepIndex(current);
  const furthestIndex = stepIndex(furthest);

  return (
    <nav aria-label="Progress">
      <ol className={styles.steps}>
        {STEPS.map((step, index) => {
          const isCurrent = index === currentIndex;
          const isDone = index < currentIndex;
          const canVisit = !isCurrent && index <= furthestIndex;
          const className = [styles.step, isCurrent && styles.current, isDone && styles.done]
            .filter(Boolean)
            .join(' ');

          return (
            <li key={step.id} className={className} aria-current={isCurrent ? 'step' : undefined}>
              {canVisit ? (
                <button type="button" className={styles.link} onClick={() => onSelect(step.id)}>
                  <span className={styles.number}>{index + 1}</span>
                  <span>{step.label}</span>
                </button>
              ) : (
                <span className={styles.link}>
                  <span className={styles.number}>{index + 1}</span>
                  <span>{step.label}</span>
                </span>
              )}
            </li>
          );
        })}
      </ol>
    </nav>
  );
}
