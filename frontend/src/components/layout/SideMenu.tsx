import { useEffect, useRef, type MouseEvent } from 'react';
import { Link, useNavigate } from 'react-router';
import { useCatalogFilters } from '../../api/queries';
import { useAuth } from '../../auth/useAuth';
import { useCart } from '../../cart/useCart';
import { useOverlay } from '../../lib/useOverlay';
import { CartIcon, CategoryIcon, CloseIcon, StoreIcon, UserIcon } from '../icons';
import Logo from '../Logo';
import styles from './SideMenu.module.css';

/** The phone menu that slides in from the left (opened by ☰). */
export default function SideMenu({ onClose }: { onClose: () => void }) {
  const { data } = useCatalogFilters();
  const closeButton = useRef<HTMLButtonElement>(null);
  const { user, logout } = useAuth();
  const { count } = useCart();
  const navigate = useNavigate();
  const panel = useRef<HTMLDivElement>(null);
  useOverlay(onClose, panel);

  // Move keyboard focus into the menu when it opens (accessibility).
  useEffect(() => closeButton.current?.focus(), []);

  // Any link click inside the menu closes it.
  function handleClick(event: MouseEvent) {
    if ((event.target as HTMLElement).closest('a')) onClose();
  }

  return (
    <>
      <div className={styles.backdrop} onClick={onClose} />
      <div ref={panel} className={styles.panel} role="dialog" aria-modal="true" aria-label="Menu">
        <div className={styles.top}>
          <Logo compact />
          <button ref={closeButton} type="button" className={styles.close} onClick={onClose} aria-label="Close menu">
            <CloseIcon />
          </button>
        </div>

        <nav onClick={handleClick}>
          <ul className={styles.links}>
            <li>
              <Link to="/store" className={styles.link}>
                <StoreIcon /> All products
              </Link>
            </li>
            {data?.categories.map((category) => (
              <li key={category.slug}>
                <Link to={`/store?category=${category.slug}`} className={styles.link}>
                  <CategoryIcon name={category.icon} /> {category.name}
                </Link>
              </li>
            ))}
          </ul>
          <div className={styles.divider} />
          <ul className={styles.links}>
            <li>
              <Link to="/cart" className={styles.link}>
                <CartIcon /> Cart{count > 0 && ` (${count})`}
              </Link>
            </li>
            {user ? (
              <>
                <li>
                  <Link to="/orders" className={styles.link}>
                    <UserIcon /> My orders
                  </Link>
                </li>
                <li>
                  <button
                    type="button"
                    className={styles.link}
                    onClick={() => {
                      logout();
                      onClose();
                      navigate('/');
                    }}
                  >
                    <CloseIcon /> Log out ({user.name})
                  </button>
                </li>
              </>
            ) : (
              <li>
                <Link to="/login" className={styles.link}>
                  <UserIcon /> Log in / Register
                </Link>
              </li>
            )}
          </ul>
        </nav>
      </div>
    </>
  );
}
