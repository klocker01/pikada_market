import { useEffect, useRef } from 'react';
import { Outlet, ScrollRestoration, useLocation } from 'react-router';
import BackendStatus from '../BackendStatus';
import Footer from './Footer';
import Header from './Header';
import styles from './Layout.module.css';

/**
 * The frame around every page: header, the page itself (<Outlet />), footer.
 * Django comparison: base.html with {% block content %}; <Outlet /> is the block.
 */
export default function Layout() {
  const { pathname } = useLocation();
  const main = useRef<HTMLElement>(null);
  const previousPath = useRef(pathname);

  // In a single-page app the browser doesn't announce a new page. Moving the
  // focus to <main> on every page change makes screen readers read the new
  // page, and the next Tab starts there (like after a normal page load).
  useEffect(() => {
    if (previousPath.current === pathname) return;
    previousPath.current = pathname;
    main.current?.focus({ preventScroll: true });
  }, [pathname]);

  return (
    <div className={styles.app}>
      <a href="#main" className={styles.skipLink}>
        Skip to content
      </a>
      <BackendStatus />
      <Header />
      <main id="main" ref={main} tabIndex={-1} className={styles.main}>
        <Outlet />
      </main>
      <Footer />
      {/* Scroll to the top on navigation; restore the position on "back". */}
      <ScrollRestoration />
    </div>
  );
}
