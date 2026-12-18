import Button from './legacy/Button';
import styles from './InlineError.module.css';

interface InlineErrorProps {
  message: string;
  onRetry?: () => void;
  retryLabel?: string;
}

export function InlineError({ message, onRetry, retryLabel = 'Try again' }: InlineErrorProps) {
  return (
    <div className={styles.error} role="alert">
      <p className={styles.message}>{message}</p>
      {onRetry ? (
        <Button variant="secondary" size="sm" label={retryLabel} onClick={onRetry} />
      ) : null}
    </div>
  );
}
