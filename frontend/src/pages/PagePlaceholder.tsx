import { Container } from '../components/ui/Container';
import styles from './PagePlaceholder.module.css';

/** Temporary page body until the real page is built in a later phase. */
export default function PagePlaceholder({ title, phase }: { title: string; phase: number }) {
  return (
    <Container className={styles.page}>
      {/* React 19 moves <title> into <head> automatically. */}
      <title>{`${title} · Pikada Market`}</title>
      <h1>{title}</h1>
      <p className={styles.note}>This page is built in Phase {phase}.</p>
    </Container>
  );
}
