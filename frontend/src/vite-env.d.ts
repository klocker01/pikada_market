/// <reference types="vite/client" />

/**
 * Types for our environment variables.
 * Vite only exposes variables that start with "VITE_" to browser code,
 * through `import.meta.env` (similar to `process.env` in Node).
 */
interface ImportMetaEnv {
  /** Base URL of the Laravel API, e.g. "https://pikada-market-api.onrender.com" */
  readonly VITE_API_URL?: string;
}

interface ImportMeta {
  readonly env: ImportMetaEnv;
}
