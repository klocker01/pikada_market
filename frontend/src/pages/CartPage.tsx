import { useCartQuote } from '../api/queries';
import CartItem from '../components/cart/CartItem';
import CartSummary from '../components/cart/CartSummary';
import { CartIcon } from '../components/icons';
import { Button, ButtonLink } from '../components/ui/Button';
import { Container } from '../components/ui/Container';
import { ErrorState } from '../components/ui/ErrorState';
import { useCart } from '../cart/useCart';
import styles from './CartPage.module.css';

/**
 * /cart. The browser knows WHAT is in the cart (offer ids + quantities);
 * the API says what it costs TODAY and whether it's still in stock.
 */
export default function CartPage() {
  const cart = useCart();
  const quote = useCartQuote(cart.lines);

  if (cart.lines.length === 0) {
    return (
      <Container className={styles.page}>
        <title>Cart · Pikada Market</title>
        <div className={styles.empty}>
          <CartIcon size={48} />
          <h1 className={styles.emptyTitle}>Your cart is empty</h1>
          <p className={styles.muted}>Find a game, gift card or software key and add it here.</p>
          <ButtonLink to="/store" size="lg">
            Browse the store
          </ButtonLink>
        </div>
      </Container>
    );
  }

  // Quote items by offer id, so each stored line finds its price and stock.
  const itemsById = new Map(quote.data?.items.map((item) => [item.offer_id, item]));
  // A quote for an older version of the cart is still on screen while the new one loads.
  const upToDate = quote.data !== undefined && !quote.isPlaceholderData;

  return (
    <Container className={styles.page}>
      <title>{`Cart (${cart.count}) · Pikada Market`}</title>
      <h1 className={styles.title}>
        Cart <span className={styles.muted}>({cart.count})</span>
      </h1>

      <div className={styles.layout}>
        <div>
          {quote.isError ? (
            <ErrorState message="Prices could not be loaded." onRetry={() => quote.refetch()} />
          ) : (
            <ul className={styles.items} data-loading={quote.isPlaceholderData || undefined}>
              {cart.lines.map((line) => (
                <CartItem
                  key={line.offer_id}
                  line={line}
                  item={itemsById.get(line.offer_id)}
                  onQuantity={(quantity) => cart.setQuantity(line.offer_id, quantity)}
                  onRemove={() => cart.remove(line.offer_id)}
                />
              ))}
            </ul>
          )}
          <Button variant="ghost" className={styles.clear} onClick={cart.clear}>
            Empty the cart
          </Button>
        </div>

        <CartSummary quote={quote.data} count={cart.count}>
          {upToDate && !quote.data.can_checkout && (
            <p className={styles.blocked} role="status">
              Some items can't be bought right now. Fix or remove them first.
            </p>
          )}
          {upToDate && quote.data.can_checkout ? (
            <ButtonLink to="/checkout" size="lg" fullWidth>
              Proceed to checkout
            </ButtonLink>
          ) : (
            <Button size="lg" fullWidth disabled>
              Proceed to checkout
            </Button>
          )}
        </CartSummary>
      </div>
    </Container>
  );
}
