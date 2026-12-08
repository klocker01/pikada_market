# Interview notes

> Simple-English explanations of every part of the project, written to prepare for the interview.
> After each phase there are 3 practice questions with model answers.

---

## Phase 0 — Setup

### What was done
- Created the repository layout: `backend/` (Laravel API), `frontend/` (React app), `docs/` (documentation) and `scripts/` (helper scripts).
- Wrote the README (what the project is, architecture, why this scope, setup).
- Wrote `docs/ARCHITECTURE.md`: database tables, API endpoints and the main flows (homepage blocks, search, checkout).
- Wrote `docs/PROJECT_STATUS.md`: a "living" status page with decisions, mistakes, risks and next steps.
- Wrote `scripts/export_conversation.py`. It turns the AI assistant's raw session logs (JSON Lines files) into readable Markdown in `docs/ai-logs/`, and it removes private data (email, home folder path, passwords, tokens) before anything is committed to the public repo.

### How the log export works (Python)
1. Find the folder where Claude Code keeps this project's sessions (`~/.claude/projects/<path-with-dashes>/`).
2. Read each `.jsonl` file line by line. Each line is one JSON object, such as a user message, an assistant reply, a tool call or a tool result.
3. Keep only real conversation entries and skip internal ones.
4. Pass every piece of text through `redact()`, which uses regular expressions to replace emails, home paths and secrets.
5. Write one Markdown file per session plus an index `README.md`.

### Practice questions

**Q1. Why is the database on Neon and not on Render's free PostgreSQL?**
Render's free database expires after 30 days and is deleted 14 days later. A reviewer opening the demo after a month would see a broken site. Neon's free database does not expire.

**Q2. Why does login use a token in a header instead of a cookie? What is the risk of keeping it in `localStorage`?**
The frontend (`vercel.app`) and backend (`onrender.com`) are different sites, and browsers block cookies between different sites. A token sent in the `Authorization: Bearer …` header works across domains.
Risk: if an attacker can run JavaScript on our page (an XSS attack), the script can read `localStorage` and steal the token. `httpOnly` cookies can't be read by JavaScript, so they are safer when frontend and backend share one domain.

**Q3. Why does the log export run everything through `redact()`?**
The repository is public. Raw logs contain personal data (email, home folder path) and could contain secrets (database passwords, tokens, the Laravel `APP_KEY`). `redact()` replaces them with placeholders before anything is committed.
