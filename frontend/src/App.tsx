import BackendStatus from './components/BackendStatus';

/**
 * Phase 1 placeholder page. It proves the whole deployment chain works
 * (Vercel → Render → Neon). The real layout replaces it in Phase 7.
 */
export default function App() {
  return (
    <main className="placeholder">
      <h1>Pikada Market</h1>
      <p>A digital game key marketplace. Coming soon.</p>
      <BackendStatus />
      <p className="demo-note">
        Demo project for the Eneba internship assessment. Not affiliated with Eneba. No real
        payments.
      </p>
    </main>
  );
}
