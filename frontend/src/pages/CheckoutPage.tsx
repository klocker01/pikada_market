import { useMutation, useQueryClient } from '@tanstack/react-query';
import { useRef, useState } from 'react';
import { Link, useNavigate } from 'react-router';
import { checkout } from '../api/cart';
import { ApiError } from '../api/client';
import { ACCOUNT_KEY, cartQuoteKey, orderKey, useCartQuote } from '../api/queries';
import type { CheckoutErrorBody, Order, PaymentMethod } from '../api/types';
import { useAuth } from '../auth/useAuth';
import { useCart } from '../cart/useCart';
import CartSummary from '../components/cart/CartSummary';
import { LockIcon } from '../components/icons';
import { Button, ButtonLink } from '../components/ui/Button';
import { Container } from '../components/ui/Container';
import { ErrorState } from '../components/ui/ErrorState';
import { Skeleton } from '../components/ui/Skeleton';
import { formatPrice } from '../lib/format';
import styles from './CheckoutPage.module.css';

type Problem = { title: string; text: string };

/**
 * /checkout (login required). Shows the order, then pays with the simulated
 * gateway. The buyer picks the outcome: success or decline.
 */
export default function CheckoutPage() {
  const { user } = useAuth();
  const cart = useCart();
  const quote = useCartQuote(cart.lines);
  const queryClient = useQueryClient();
  const navigate = useNavigate();
  const [problem, setProblem] = useState<Problem | null>(null);

  /*
   * Idempotency key: one random id per purchase attempt.
   * If the answer gets lost (timeout, network error), "Pay" again sends the
   * SAME id, and the server returns the order it already made instead of
   * charging twice. A clear "no" (declined, cart changed) gets a new id,
   * because the next click is a new attempt.
   */
  const idempotencyKey = useRef(crypto.randomUUID());

  const pay = useMutation({
    mutationFn: (method: PaymentMethod) =>
      checkout({
        // The prices the buyer sees on this page. The server charges its own
        // prices and refuses (409) if they differ from these.
        items: quote.data!.items.map((item) => ({
          offer_id: item.offer_id,
          quantity: item.quantity,
          unit_price_cents: item.unit_price_cents ?? 0,
        })),
        payment_method: method,
        idempotency_key: idempotencyKey.current,
      }),
    onMutate: () => setProblem(null),
    onSuccess: (order: Order) => {
      // The order (with keys) is already here: put it in the cache, so the
      // order page shows it without asking the API again.
      queryClient.setQueryData(orderKey(order.id), order);
      queryClient.invalidateQueries({ queryKey: [ACCOUNT_KEY, 'orders'] });
      // Stock changed: product lists and pages should reload when visited.
      for (const key of ['products', 'product', 'home-block']) queryClient.invalidateQueries({ queryKey: [key] });
      // replace: the Back button shouldn't return to a checkout with an empty cart.
      navigate(`/orders/${order.id}`, { replace: true, state: { justPaid: true } });
      cart.clear();
    },
    onError: (error) => setProblem(describeError(error)),
  });

  /** Turns an API error into a message, and decides whether the next click is a new attempt. */
  function describeError(error: Error): Problem {
    if (!(error instanceof ApiError) || error.status >= 500) {
      // Unknown outcome: keep the same idempotency key, so a retry can't pay twice.
      return { title: 'No answer from the server', text: 'Try again. If the payment went through, you will not be charged twice.' };
    }
    idempotencyKey.current = crypto.randomUUID();

    if (error.status === 402) {
      return { title: 'Payment declined', text: 'The simulated payment was declined. Nothing was charged and your cart is unchanged.' };
    }
    if (error.status === 409) {
      // The answer includes the fresh cart: show the new prices and stock right away.
      const body = error.body as CheckoutErrorBody;
      queryClient.setQueryData(cartQuoteKey(cart.lines), body.cart);
      return { title: 'Your cart changed', text: `${error.message} Check the updated cart below, then pay again.` };
    }
    if (error.status === 429) {
      return { title: 'Too many attempts', text: 'Wait a minute, then try again.' };
    }
    return { title: 'Payment failed', text: error.message };
  }

  if (cart.lines.length === 0) {
    return (
      <Container className={styles.page}>
        <title>Checkout · Pikada Market</title>
        <div className={styles.empty}>
          <h1 className={styles.title}>Your cart is empty</h1>
          <ButtonLink to="/store">Browse the store</ButtonLink>
        </div>
      </Container>
    );
  }

  const ready = quote.data !== undefined && !quote.isPlaceholderData;
  const canPay = ready && quote.data.can_checkout && !pay.isPending;

  return (
    <Container className={styles.page}>
      <title>Checkout · Pikada Market</title>
      <h1 className={styles.title}>Checkout</h1>

      {problem && (
        <div className={styles.problem} role="alert">
          <strong>{problem.title}</strong>
          <p>{problem.text}</p>
        </div>
      )}

      <div className={styles.layout}>
        <section aria-labelledby="order-heading" className={styles.panel}>
          <div className={styles.panelHeader}>
            <h2 id="order-heading" className={styles.heading}>
              Your order
            </h2>
            <Link to="/cart" className={styles.edit}>
              Edit cart
            </Link>
          </div>

          {quote.isPending && <Skeleton className={styles.skeleton} />}
          {quote.isError && <ErrorState message="Prices could not be loaded." onRetry={() => quote.refetch()} />}
          {quote.data && (
            <ul className={styles.lines}>
              {quote.data.items.map((item) => (
                <li key={item.offer_id} className={styles.line}>
                  <div>
                    <p className={styles.lineTitle}>{item.product?.title ?? 'Unavailable item'}</p>
                    <p className={styles.lineMeta}>
                      {item.seller && `Sold by ${item.seller.name} · `}
                      {item.quantity} × {item.unit_price_cents !== null ? formatPrice(item.unit_price_cents) : '–'}
                    </p>
                    {item.problem && <p className={styles.lineProblem}>Can't be bought right now. Fix it in the cart.</p>}
                  </div>
                  <strong>{formatPrice(item.line_total_cents)}</strong>
                </li>
              ))}
            </ul>
          )}
        </section>

        <CartSummary quote={quote.data} count={cart.count}>
          <div className={styles.payment}>
            <h2 className={styles.heading}>
              <LockIcon size={18} /> Payment
            </h2>
            <p className={styles.demoNote}>
              Demo shop: no real payment and no card details. Choose how the simulated payment ends.
            </p>
            <Button size="lg" fullWidth disabled={!canPay} onClick={() => pay.mutate('simulated_success')}>
              {pay.isPending && pay.variables === 'simulated_success'
                ? 'Paying…'
                : `Pay ${quote.data ? formatPrice(quote.data.total_cents) : ''}`}
            </Button>
            <Button variant="outline" fullWidth disabled={!canPay} onClick={() => pay.mutate('simulated_decline')}>
              {pay.isPending && pay.variables === 'simulated_decline' ? 'Paying…' : 'Simulate a declined payment'}
            </Button>
            {ready && !quote.data.can_checkout && (
              <p className={styles.lineProblem}>
                Some items can't be bought right now. <Link to="/cart">Review your cart</Link>.
              </p>
            )}
            <p className={styles.account}>Logged in as {user?.email}</p>
          </div>
        </CartSummary>
      </div>
    </Container>
  );
}
