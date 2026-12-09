import { isRouteErrorResponse, useRouteError } from 'react-router';
import Logo from '../components/Logo';
import styles from './RouteError.module.css';

/**
 * Shown if a page crashes while rendering (React Router's error boundary),
 * instead of a blank white screen.
 */
export default function RouteError() {
  const error = useRouteError();
  const message = isRouteErrorResponse(error) ? `${error.status} ${error.statusText}` : 'Unexpected error';

  return (
    <div className={styles.page}>
      <title>Something went wrong · Pikada Market</title>
      <Logo />
      <h1>Something went wrong</h1>
      <p className={styles.detail}>{message}</p>
      <a href="/" className={styles.home}>
        Back to the homepage
      </a>
    </div>
  );
}
