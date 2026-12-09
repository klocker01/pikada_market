import { useCallback, useState } from 'react';
import { Link } from 'react-router';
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
 * (Cart count and the logged-in user are added in Phase 9.)
 */
export default function Header() {
  const [menuOpen, setMenuOpen] = useState(false);
  const [searchOpen, setSearchOpen] = useState(false);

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
          <Link to="/cart" className={styles.iconButton} aria-label="Cart">
            <CartIcon />
          </Link>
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
        </nav>
      </Container>

      <CategoryNav />

      {menuOpen && <SideMenu onClose={closeMenu} />}
      {searchOpen && <SearchOverlay onClose={closeSearch} />}
    </header>
  );
}
