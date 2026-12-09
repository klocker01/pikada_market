import { useMutation } from '@tanstack/react-query';
import { useState, type FormEvent } from 'react';
import { Link, Navigate, useSearchParams } from 'react-router';
import { useAuth } from '../auth/useAuth';
import { safeRedirect } from '../auth/redirect';
import { Button } from '../components/ui/Button';
import { Container } from '../components/ui/Container';
import { TextField } from '../components/ui/TextField';
import { fieldErrors, formError } from '../lib/apiErrors';
import styles from '../components/auth/AuthCard.module.css';

/** Public demo account (seeded on the server) so reviewers don't need to register. */
const DEMO = { email: 'demo@pikada.test', password: 'demo12345' };

export default function LoginPage() {
  const { user, login } = useAuth();
  const [params] = useSearchParams();
  const redirectTo = safeRedirect(params.get('redirect'));
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');

  // useMutation = React Query for requests that CHANGE something (POST).
  // It tracks isPending and error for us.
  const mutation = useMutation({ mutationFn: () => login(email, password) });

  // Logged in (also right after a successful login): go where the user wanted to go.
  if (user) return <Navigate to={redirectTo} replace />;

  function submit(event: FormEvent) {
    event.preventDefault();
    mutation.mutate();
  }

  const errors = fieldErrors(mutation.error);
  const generalError = formError(mutation.error);
  const registerLink = redirectTo === '/' ? '/register' : `/register?redirect=${encodeURIComponent(redirectTo)}`;

  return (
    <Container className={styles.page}>
      <title>Log in · Pikada Market</title>
      <div className={styles.card}>
        <h1 className={styles.title}>Log in</h1>
        {redirectTo.startsWith('/checkout') && <p className={styles.intro}>Log in to finish your purchase. Your cart is saved.</p>}

        <div className={styles.demo}>
          <span>
            Demo account: <code>{DEMO.email}</code> / <code>{DEMO.password}</code>
          </span>
          <Button
            variant="ghost"
            onClick={() => {
              setEmail(DEMO.email);
              setPassword(DEMO.password);
            }}
          >
            Fill in
          </Button>
        </div>

        <form className={styles.form} onSubmit={submit} noValidate>
          {generalError && (
            <p className={styles.formError} role="alert">
              {generalError}
            </p>
          )}
          <TextField
            label="Email"
            type="email"
            autoComplete="email"
            required
            value={email}
            onChange={(event) => setEmail(event.target.value)}
            error={errors.email}
          />
          <TextField
            label="Password"
            type="password"
            autoComplete="current-password"
            required
            value={password}
            onChange={(event) => setPassword(event.target.value)}
            error={errors.password}
          />
          <Button type="submit" size="lg" fullWidth disabled={mutation.isPending}>
            {mutation.isPending ? 'Logging in…' : 'Log in'}
          </Button>
        </form>

        <p className={styles.switch}>
          New here? <Link to={registerLink}>Create an account</Link>
        </p>
      </div>
    </Container>
  );
}
