# legacy-listings-support

[![test](https://github.com/marchikx/legacy-listings-support/actions/workflows/test.yml/badge.svg)](https://github.com/marchikx/legacy-listings-support/actions/workflows/test.yml)

A small inherited real-estate listings app (PHP API, Vue 3 frontend, Python partner export) and four production-support incidents worked through end to end: a failing test that reproduces the report, the root cause, the fix, and a write-up. The incidents are typical cases reproduced on purpose, not client data. Git history shows each one red, then green.

| Incident | What the user saw | Root cause | Layers fixed |
|---|---|---|---|
| [INC-1](docs/incidents/INC-1-duplicate-viewing-requests.md) | Two identical viewing requests from one visitor | No in-flight guard in the form, no idempotency in the API | Vue, PHP |
| [INC-2](docs/incidents/INC-2-price-filter-empty-list.md) | "Max price 120 000" returns no listings | `parseInt` / `(float)` silently read it as 120 | Vue, PHP |
| [INC-3](docs/incidents/INC-3-partner-feed-missing-listings.md) | Newest listings missing from the partner feed | `total_pages` rounded down; export trusted it | PHP, Python |
| [INC-4](docs/incidents/INC-4-description-runs-script.md) | A description pasted from a partner portal runs script (stored XSS) | `v-html` on agent text; no CSP | Vue, PHP |

**Tests:** 33 on every push: 12 PHP (dependency-free runner), 14 Vitest + Vue Test Utils, 5 pytest, 2 Playwright end-to-end. Breaking any fix on purpose turns its tests red.

```bash
npm ci && npm test                  # Vue
php backend/tests/run.php           # PHP (needs pdo_sqlite)
pip install pytest && python -m pytest sync
npx playwright install chromium && npm run test:e2e   # builds the UI, starts php -S on :8080 (LLS_PORT to change)
```

Run locally: `npm run build && php -S 127.0.0.1:8080 backend/public/index.php`, then open http://127.0.0.1:8080.
Partner export: `python sync/partner_export.py http://127.0.0.1:8080 out/feed.csv`.

MIT licence.
