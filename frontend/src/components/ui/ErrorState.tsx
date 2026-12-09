import { Button } from './Button';
import styles from './ErrorState.module.css';

/** "Something failed" box with an optional "Try again" button. */
export function ErrorState({ message = 'Something went wrong.', onRetry }: { message?: string; onRetry?: () => void }) {
  return (
    <div className={styles.box} role="alert">
      <p>{message}</p>
      {onRetry && (
        <Button variant="outline" onClick={onRetry}>
          Try again
        </Button>
      )}
    </div>
  );
}
