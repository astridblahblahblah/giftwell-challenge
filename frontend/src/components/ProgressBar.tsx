import styles from './ProgressBar.module.css';

interface ProgressBarProps {
  value: number;
  label: string;
  colour?: string;
}

/** A horizontal bar for a percentage from 0 to 100. */
export function ProgressBar({ value, label, colour }: ProgressBarProps) {
  const clamped = Math.min(100, Math.max(0, value));

  return (
    <div
      className={styles.track}
      role="progressbar"
      aria-label={label}
      aria-valuemin={0}
      aria-valuemax={100}
      aria-valuenow={clamped}
    >
      <div
        className={styles.fill}
        style={{ width: `${clamped}%`, ...(colour ? { backgroundColor: colour } : {}) }}
      />
    </div>
  );
}
