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

/** The API's password rule (RegisterRequest), shown before the user types. */
const PASSWORD_HINT = 'At least 8 characters, with letters and numbers.';

export default function RegisterPage() {
  const { user, register } = useAuth();
  const [params] = useSearchParams();
  const redirectTo = safeRedirect(params.get('redirect'));
  const [form, setForm] = useState({ name: '', email: '', password: '', password_confirmation: '' });

  const mutation = useMutation({ mutationFn: () => register(form) });

  if (user) return <Navigate to={redirectTo} replace />;

  /** One change handler for all four inputs, keyed by the input's name. */
  function change(event: React.ChangeEvent<HTMLInputElement>) {
    setForm((current) => ({ ...current, [event.target.name]: event.target.value }));
  }

  function submit(event: FormEvent) {
    event.preventDefault();
    mutation.mutate();
  }

  // The server is the judge of what's valid; its 422 messages are shown under each field.
  const errors = fieldErrors(mutation.error);
  const generalError = formError(mutation.error);
  const loginLink = redirectTo === '/' ? '/login' : `/login?redirect=${encodeURIComponent(redirectTo)}`;

  return (
    <Container className={styles.page}>
      <title>Create an account · Pikada Market</title>
      <div className={styles.card}>
        <h1 className={styles.title}>Create an account</h1>
        <p className={styles.intro}>Fictional shop: use any email address, nothing is sent to it.</p>

        <form className={styles.form} onSubmit={submit} noValidate>
          {generalError && (
            <p className={styles.formError} role="alert">
              {generalError}
            </p>
          )}
          <TextField label="Name" name="name" autoComplete="name" required maxLength={100} value={form.name} onChange={change} error={errors.name} />
          <TextField label="Email" name="email" type="email" autoComplete="email" required value={form.email} onChange={change} error={errors.email} />
          <TextField
            label="Password"
            name="password"
            type="password"
            autoComplete="new-password"
            required
            hint={PASSWORD_HINT}
            value={form.password}
            onChange={change}
            error={errors.password}
          />
          <TextField
            label="Repeat password"
            name="password_confirmation"
            type="password"
            autoComplete="new-password"
            required
            value={form.password_confirmation}
            onChange={change}
            error={errors.password_confirmation}
          />
          <Button type="submit" size="lg" fullWidth disabled={mutation.isPending}>
            {mutation.isPending ? 'Creating account…' : 'Create account'}
          </Button>
        </form>

        <p className={styles.switch}>
          Already have an account? <Link to={loginLink}>Log in</Link>
        </p>
      </div>
    </Container>
  );
}
