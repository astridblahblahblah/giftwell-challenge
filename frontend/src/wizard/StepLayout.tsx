import type { ReactNode } from 'react';
import styles from './StepLayout.module.css';

interface StepLayoutProps {
  title: string;
  description?: ReactNode;
  children: ReactNode;
  actions?: ReactNode;
}

/**
 * Shared frame for each wizard step. The heading receives focus when the step
 * changes, so keyboard and screen reader users land at the top of the new step.
 */
export function StepLayout({ title, description, children, actions }: StepLayoutProps) {
  return (
    <div className={styles.step}>
      <header className={styles.header}>
        <h2 className={styles.title} tabIndex={-1} data-step-heading>
          {title}
        </h2>
        {description ? <p className={styles.description}>{description}</p> : null}
      </header>
      <div className={styles.body}>{children}</div>
      {actions ? <div className={styles.actions}>{actions}</div> : null}
    </div>
  );
}
