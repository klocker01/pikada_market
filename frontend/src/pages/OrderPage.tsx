import { Link, useLocation, useParams } from 'react-router';
import { ApiError } from '../api/client';
import { useOrder } from '../api/queries';
import { CheckIcon } from '../components/icons';
import KeyCode from '../components/orders/KeyCode';
import { Breadcrumbs } from '../components/ui/Breadcrumbs';
import { Container } from '../components/ui/Container';
import { ErrorState } from '../components/ui/ErrorState';
import { Skeleton } from '../components/ui/Skeleton';
import { formatDateTime, formatPrice } from '../lib/format';
import NotFoundPage from './NotFoundPage';
import styles from './OrderPage.module.css';

/** /orders/:id (login required): one order with its delivered keys. */
export default function OrderPage() {
  const { id = '' } = useParams();
  // Set by the checkout page right after a successful payment.
  const justPaid = (useLocation().state as { justPaid?: boolean } | null)?.justPaid === true;
  const { data: order, isPending, isError, error, refetch } = useOrder(id);

  if (isPending) {
    return (
      <Container className={styles.page}>
        <Skeleton className={styles.skeleton} />
      </Container>
    );
  }

  if (isError) {
    // Not ours or doesn't exist: the API says 404 either way.
    if (error instanceof ApiError && error.status === 404) return <NotFoundPage />;
    return (
      <Container className={styles.page}>
        <ErrorState message="This order could not be loaded." onRetry={() => refetch()} />
      </Container>
    );
  }

  return (
    <Container className={styles.page}>
      <title>{`Order #${order.id} · Pikada Market`}</title>
      <Breadcrumbs items={[{ label: 'Home', to: '/' }, { label: 'My orders', to: '/orders' }, { label: `Order #${order.id}` }]} />

      {justPaid && (
        <div className={styles.success} role="status">
          <CheckIcon size={28} />
          <div>
            <strong>Payment successful</strong>
            <p>Your keys are below. You can always find them again under “My orders”.</p>
          </div>
        </div>
      )}

      <div className={styles.header}>
        <h1 className={styles.title}>Order #{order.id}</h1>
        <dl className={styles.facts}>
          <div>
            <dt>Date</dt>
            <dd>{formatDateTime(order.paid_at ?? order.created_at)}</dd>
          </div>
          <div>
            <dt>Status</dt>
            <dd>{order.status === 'paid' ? 'Paid' : 'Pending'}</dd>
          </div>
          {order.payment_reference && (
            <div>
              <dt>Payment reference (simulated)</dt>
              <dd>{order.payment_reference}</dd>
            </div>
          )}
          <div>
            <dt>Total</dt>
            <dd>{formatPrice(order.total_cents)}</dd>
          </div>
        </dl>
      </div>

      <ul className={styles.items}>
        {order.items.map((item) => (
          <li key={item.id} className={styles.item}>
            <div className={styles.itemHeader}>
              {item.cover_url && <img src={item.cover_url} alt="" width={300} height={400} className={styles.cover} />}
              <div className={styles.itemInfo}>
                <p className={styles.itemTitle}>
                  {item.product_slug ? <Link to={`/product/${item.product_slug}`}>{item.product_title}</Link> : item.product_title}
                </p>
                <p className={styles.muted}>
                  Sold by {item.seller_name} · {item.quantity} × {formatPrice(item.unit_price_cents)}
                </p>
              </div>
              <strong className={styles.lineTotal}>{formatPrice(item.line_total_cents)}</strong>
            </div>

            <div className={styles.keys}>
              <p className={styles.keysLabel}>{item.quantity === 1 ? 'Your key' : 'Your keys'}</p>
              {(item.keys ?? []).map((code) => (
                <KeyCode key={code} code={code} />
              ))}
            </div>
          </li>
        ))}
      </ul>

      <p className={styles.note}>These are fake demo keys. They don't activate anything.</p>
    </Container>
  );
}
