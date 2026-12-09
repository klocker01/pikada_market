import { Link } from 'react-router';
import { useAuth } from '../../auth/useAuth';
import Logo from '../Logo';
import { Container } from '../ui/Container';
import styles from './Footer.module.css';

/** Bottom of every page, with the required demo notice. */
export default function Footer() {
  const { user } = useAuth();

  return (
    <footer className={styles.footer}>
      <Container>
        <div className={styles.top}>
          <Logo />
          <nav aria-label="Footer">
            <ul className={styles.links}>
              <li><Link to="/store">Store</Link></li>
              <li><Link to="/cart">Cart</Link></li>
              <li><Link to="/orders">My orders</Link></li>
              {!user && <li><Link to="/login">Log in</Link></li>}
            </ul>
          </nav>
        </div>

        <p className={styles.demoNote}>
          <strong>Demo project for the Eneba internship assessment.</strong> Not affiliated with Eneba. No real payments.
        </p>
        <p className={styles.small}>
          All games, sellers and keys are fictional. Platform names only describe where a key would be used.
        </p>
      </Container>
    </footer>
  );
}
