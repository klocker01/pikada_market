import { Outlet, ScrollRestoration } from 'react-router';
import BackendStatus from '../BackendStatus';
import Footer from './Footer';
import Header from './Header';
import styles from './Layout.module.css';

/**
 * The frame around every page: header, the page itself (<Outlet />), footer.
 * Django comparison: base.html with {% block content %}; <Outlet /> is the block.
 */
export default function Layout() {
  return (
    <div className={styles.app}>
      <a href="#main" className={styles.skipLink}>
        Skip to content
      </a>
      <BackendStatus />
      <Header />
      <main id="main" className={styles.main}>
        <Outlet />
      </main>
      <Footer />
      {/* Scroll to the top on navigation; restore the position on "back". */}
      <ScrollRestoration />
    </div>
  );
}
