# Pikada Market: frontend (React + TypeScript + Vite)

See the [main README](../README.md) for setup, architecture and deployment.

| Command | What it does |
|---|---|
| `npm install` | Install dependencies |
| `npm run dev` | Dev server at http://localhost:5173 |
| `npm run build` | Type-check and build for production into `dist/` |
| `npm run lint` | Lint the code (oxlint) |

`vercel.json` sends every URL to `index.html`, so client-side routes like `/product/abc` work on page refresh.
