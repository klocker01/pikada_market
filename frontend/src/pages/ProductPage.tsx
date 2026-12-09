import { useParams } from 'react-router';
import { ApiError } from '../api/client';
import { useProduct } from '../api/queries';
import OfferList from '../components/product/OfferList';
import Price from '../components/product/Price';
import RegionBadge from '../components/product/RegionBadge';
import { Breadcrumbs } from '../components/ui/Breadcrumbs';
import { Container } from '../components/ui/Container';
import { ErrorState } from '../components/ui/ErrorState';
import { Skeleton } from '../components/ui/Skeleton';
import { formatDate } from '../lib/format';
import NotFoundPage from './NotFoundPage';
import styles from './ProductPage.module.css';

/** /product/:slug: details and every seller's offer for one product. */
export default function ProductPage() {
  const { slug = '' } = useParams();
  const { data: product, isPending, isError, error, refetch } = useProduct(slug);

  if (isPending) {
    return (
      <Container className={styles.page}>
        <div className={styles.top}>
          <Skeleton className={styles.coverSkeleton} />
          <Skeleton className={styles.summarySkeleton} />
        </div>
      </Container>
    );
  }

  if (isError) {
    if (error instanceof ApiError && error.status === 404) return <NotFoundPage />;
    return (
      <Container className={styles.page}>
        <ErrorState message="This product could not be loaded." onRetry={() => refetch()} />
      </Container>
    );
  }

  const offerCount = product.offers.length;
  const details: Array<[string, string | null]> = [
    ['Platform', product.platform.name],
    ['Region', product.region.name],
    ['Category', product.category.name],
    ['Publisher', product.publisher],
    ['Developer', product.developer],
    ['Release date', product.release_date ? formatDate(product.release_date) : null],
  ];

  return (
    <Container className={styles.page}>
      <title>{`${product.title} · Pikada Market`}</title>
      <Breadcrumbs
        items={[
          { label: 'Home', to: '/' },
          { label: 'Store', to: '/store' },
          { label: product.category.name, to: `/store?category=${product.category.slug}` },
          { label: product.name },
        ]}
      />

      <div className={styles.top}>
        <img className={styles.cover} src={product.cover_url} alt={`${product.name} cover`} width={300} height={400} />

        <div className={styles.summary}>
          <h1 className={styles.title}>{product.title}</h1>
          <div className={styles.meta}>
            <RegionBadge name={product.region.name} />
            <span>{product.platform.name}</span>
            <span>Digital key</span>
          </div>

          <Price
            size="lg"
            showFrom={offerCount > 1}
            priceCents={product.price_cents}
            msrpCents={product.msrp_cents}
            discountPercent={product.discount_percent}
          />

          {product.in_stock ? (
            <p className={styles.note}>
              {offerCount} {offerCount === 1 ? 'seller offers' : 'sellers offer'} this key. It is shown on your order page right
              after payment.
            </p>
          ) : (
            <p className={styles.soldOut}>Sold out: no seller has keys right now. Check back later.</p>
          )}

          <ul className={styles.facts}>
            <li>Activate on <strong>{product.platform.name}</strong></li>
            <li>Works in: <strong>{product.region.name}</strong></li>
            <li>Instant digital delivery</li>
          </ul>
        </div>
      </div>

      <section className={styles.section} aria-labelledby="offers-heading">
        <h2 id="offers-heading" className={styles.sectionTitle}>
          Offers {offerCount > 0 && <span className={styles.muted}>({offerCount})</span>}
        </h2>
        <OfferList offers={product.offers} />
      </section>

      <section className={styles.section} aria-labelledby="about-heading">
        <h2 id="about-heading" className={styles.sectionTitle}>
          About the product
        </h2>
        <p className={styles.description}>{product.description}</p>
        <dl className={styles.details}>
          {details
            .filter(([, value]) => value)
            .map(([label, value]) => (
              <div key={label} className={styles.detail}>
                <dt>{label}</dt>
                <dd>{value}</dd>
              </div>
            ))}
        </dl>
      </section>
    </Container>
  );
}
