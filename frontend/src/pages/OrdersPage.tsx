import { Link, useSearchParams } from 'react-router';
import { useOrders } from '../api/queries';
import { ChevronRightIcon } from '../components/icons';
import { Breadcrumbs } from '../components/ui/Breadcrumbs';
import { ButtonLink } from '../components/ui/Button';
import { Container } from '../components/ui/Container';
import { ErrorState } from '../components/ui/ErrorState';
import { Pagination } from '../components/ui/Pagination';
import { Skeleton } from '../components/ui/Skeleton';
import { formatDateTime, formatPrice } from '../lib/format';
import styles from './OrdersPage.module.css';

/** /orders (login required): the user's orders, newest first. Keys are on each order's own page. */
export default function OrdersPage() {
  const [params] = useSearchParams();
  const page = Math.max(Number(params.get('page')) || 1, 1);
  const orders = useOrders(page);

  return (
    <Container className={styles.page}>
      <title>My orders · Pikada Market</title>
      <Breadcrumbs items={[{ label: 'Home', to: '/' }, { label: 'My orders' }]} />
      <h1 className={styles.title}>My orders</h1>

      {orders.isPending && <Skeleton className={styles.skeleton} />}
      {orders.isError && <ErrorState message="Your orders could not be loaded." onRetry={() => orders.refetch()} />}

      {orders.data && orders.data.data.length === 0 && (
        <div className={styles.empty}>
          <p>You haven't bought anything yet.</p>
          <ButtonLink to="/store">Browse the store</ButtonLink>
        </div>
      )}

      {orders.data && orders.data.data.length > 0 && (
        <>
          <ul className={styles.list} data-loading={orders.isPlaceholderData || undefined}>
            {orders.data.data.map((order) => {
              const titles = order.items.map((item) => item.product_title);
              return (
                <li key={order.id}>
                  <Link to={`/orders/${order.id}`} className={styles.order}>
                    <div className={styles.main}>
                      <p className={styles.orderTitle}>
                        Order #{order.id} <span className={styles.status}>{order.status === 'paid' ? 'Paid' : 'Pending'}</span>
                      </p>
                      <p className={styles.products}>
                        {titles.slice(0, 2).join(', ')}
                        {titles.length > 2 && ` and ${titles.length - 2} more`}
                      </p>
                      <p className={styles.meta}>
                        {formatDateTime(order.created_at)} · {order.item_count} {order.item_count === 1 ? 'key' : 'keys'}
                      </p>
                    </div>
                    <strong className={styles.total}>{formatPrice(order.total_cents)}</strong>
                    <ChevronRightIcon className={styles.chevron} />
                  </Link>
                </li>
              );
            })}
          </ul>
          <Pagination
            page={orders.data.meta.current_page}
            lastPage={orders.data.meta.last_page}
            hrefFor={(p) => (p > 1 ? `?page=${p}` : '/orders')}
          />
        </>
      )}
    </Container>
  );
}
