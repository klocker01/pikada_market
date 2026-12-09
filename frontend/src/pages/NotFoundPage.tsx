import { ButtonLink } from '../components/ui/Button';
import { Container } from '../components/ui/Container';
import styles from './NotFoundPage.module.css';

export default function NotFoundPage() {
  return (
    <Container className={styles.page}>
      <title>Page not found · Pikada Market</title>
      <p className={styles.code}>404</p>
      <h1>This page doesn’t exist</h1>
      <p className={styles.text}>The link may be broken, or the product was removed.</p>
      <ButtonLink to="/store">Browse the store</ButtonLink>
    </Container>
  );
}
