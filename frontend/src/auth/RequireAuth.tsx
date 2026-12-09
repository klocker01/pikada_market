import { Navigate, Outlet, useLocation } from 'react-router';
import { useAuth } from './useAuth';

/**
 * Route guard for checkout and orders: guests are sent to the login page,
 * which brings them back here afterwards (?redirect=/checkout).
 * Django comparison: @login_required with ?next=.
 * (The API checks the token too; this only avoids showing a page that can't work.)
 */
export default function RequireAuth() {
  const { user } = useAuth();
  const location = useLocation();

  if (!user) {
    const back = encodeURIComponent(location.pathname + location.search);
    return <Navigate to={`/login?redirect=${back}`} replace />;
  }

  return <Outlet />;
}
