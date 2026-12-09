import { useCallback, useState } from 'react';
import { Link, useNavigate } from 'react-router';
import { useAuth } from '../../auth/useAuth';
import { useCart } from '../../cart/useCart';
import { cx } from '../../lib/cx';
import { CartIcon, MenuIcon, SearchIcon, UserIcon } from '../icons';
import Logo from '../Logo';
import SearchBox from '../search/SearchBox';
import SearchOverlay from '../search/SearchOverlay';
import { Container } from '../ui/Container';
import CategoryNav from './CategoryNav';
import styles from './Header.module.css';
import SideMenu from './SideMenu';

/**
 * Top of every page.
 *  - Phone:           ☰  logo  ........  🔍 🛒 👤   (search and menu open full-screen panels)
 *  - Tablet/desktop:  logo  [ search box ]  🛒  👤 Log in | Register, plus the category bar
 * The cart icon shows how many keys are in the cart. Logged in, "Log in |
 * Register" becomes the user's name (-> My orders) and "Log out".
 */
export default function Header() {
  const [menuOpen, setMenuOpen] = useState(false);
  const [searchOpen, setSearchOpen] = useState(false);
  const { user, logout } = useAuth();
  const { count } = useCart();
  const navigate = useNavigate();

  function handleLogout() {
    logout();
    navigate('/');
  }

  // useCallback keeps the same function between renders, so the panels'
  // Escape-key listener isn't removed and re-added on every render.
  const closeMenu = useCallback(() => setMenuOpen(false), []);
  const closeSearch = useCallback(() => setSearchOpen(false), []);

  return (
    <header className={styles.header}>
      <Container className={styles.bar}>
        <button type="button" className={cx(styles.iconButton, styles.phoneOnly)} onClick={() => setMenuOpen(true)} aria-label="Open menu">
          <MenuIcon />
        </button>

        <Link to="/" className={styles.logoLink} aria-label="Pikada Market, home">
          <Logo responsive />
        </Link>

        <div className={styles.search}>
          <SearchBox />
        </div>

        <nav className={styles.actions} aria-label="Shortcuts">
          <button type="button" className={cx(styles.iconButton, styles.phoneOnly)} onClick={() => setSearchOpen(true)} aria-label="Search">
            <SearchIcon />
          </button>
          <Link to="/cart" className={cx(styles.iconButton, styles.cart)} aria-label={count ? `Cart, ${count} ${count === 1 ? 'item' : 'items'}` : 'Cart'}>
            <CartIcon />
            {count > 0 && (
              <span className={styles.badge} aria-hidden="true">
                {count > 99 ? '99+' : count}
              </span>
            )}
          </Link>
          {user ? (
            <div className={styles.account}>
              <Link to="/orders" className={styles.iconButton} aria-label={`My orders (${user.name})`}>
                <UserIcon />
              </Link>
              <span className={styles.accountLinks}>
                <Link to="/orders" className={styles.userName}>
                  {user.name}
                </Link>
                <span aria-hidden="true">|</span>
                <button type="button" className={styles.textButton} onClick={handleLogout}>
                  Log out
                </button>
              </span>
            </div>
          ) : (
            <div className={styles.account}>
              <Link to="/login" className={styles.iconButton} aria-label="Log in">
                <UserIcon />
              </Link>
              <span className={styles.accountLinks}>
                <Link to="/login">Log in</Link>
                <span aria-hidden="true">|</span>
                <Link to="/register">Register</Link>
              </span>
            </div>
          )}
        </nav>
      </Container>

      <CategoryNav />

      {menuOpen && <SideMenu onClose={closeMenu} />}
      {searchOpen && <SearchOverlay onClose={closeSearch} />}
    </header>
  );
}
