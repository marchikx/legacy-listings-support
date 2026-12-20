# INC-4 · A pasted description runs script in visitors' browsers

Reproduced support case (typical for listing platforms, not taken from a client). Severity: security, stored XSS.

## What was seen
An agent copied a listing description from a partner portal. The text carried an `<img onerror=…>` tag. Every visitor who opened the listings page ran that handler, which could read their cookies or rewrite the page.

## How to reproduce
1. Put `Sea views.\n<img src="x" onerror="window.__stolen = document.cookie">` into a listing's `description`.
2. Open the listings page: an `<img>` element is created and its handler runs.

Tests that reproduce it: `frontend/tests/ListingDescription.test.js`, `backend/tests/SecurityHeadersTest.php`, `e2e/description-xss.spec.js`.

## Root cause
- **Vue:** `ListingDescription.vue` turned `\n` into `<br>` and rendered the result with `v-html`, so anything in the text became live markup. The goal (keep line breaks) never needed HTML.
- **PHP:** no `Content-Security-Policy`, so the browser had no reason to refuse inline handlers.

## Fix
- Vue: plain text interpolation (Vue escapes it) plus `white-space: pre-line`, which keeps the line breaks agents type.
- PHP: `SecurityHeaders` sends a CSP on every response: `script-src 'self'`, no `unsafe-inline`, `object-src 'none'`, `frame-ancestors 'none'`; API responses get `default-src 'none'`. Plus `nosniff` and `Referrer-Policy`.
- Stored text stays as typed: escaping on output, not mangling on input, so nothing agents wrote is lost.

## Preventing a repeat
- A test fails if any component uses `v-html` (`recurrence guard` in `ListingDescription.test.js`). New rich text needs a sanitiser and a review, not a quick `v-html`.
- The e2e test checks the CSP header on the page and the API on every push.
- Finding descriptions that already carry markup (review, do not auto-edit):

```sql
SELECT id, title FROM listings
WHERE description LIKE '%<%' AND (description LIKE '%on%=%' OR description LIKE '%<script%' OR description LIKE '%javascript:%');
```
