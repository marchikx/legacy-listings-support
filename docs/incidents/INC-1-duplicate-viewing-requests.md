# INC-1 · One visitor, two viewing requests

Reproduced support case (typical for listing platforms, not taken from a client).

## What the user saw
A visitor booked a viewing and the agent called them twice: the request list had two identical rows a second apart.

## How to reproduce
1. Open a listing, click **Book a viewing**, fill in name, phone, date.
2. Double-click **Request viewing** (or click once on a slow connection, see the error, click again).
3. `GET /api/viewing-requests?listing_id=<id>` returns `count: 2`.

Tests that reproduce it: `frontend/tests/ViewingRequestForm.test.js`, `INC-1` cases in `backend/tests/ViewingRequestsTest.php`, `e2e/viewing-request.spec.js` (double-click).

## Root cause
Two layers, both missing a guard:
- **Vue:** `submit()` did not track an in-flight request, so every click sent a new POST until the first answer arrived.
- **PHP:** `POST /api/viewing-requests` inserted every call. It had no way to tell a retry from a new request.

Fixing only the button would still leave duplicates from network retries, so both layers changed.

## Fix
- Vue: `submitting` flag disables the button and ignores repeat submits; one `Idempotency-Key` (UUID) per form, reused on retry.
- PHP: migration `002_viewing_request_idempotency` adds a unique `idempotency_key`; the insert is `INSERT OR IGNORE`, so a repeated key returns `200` with the original id instead of a new row. No read-then-write race.

## Preventing a repeat
- Any new public POST endpoint accepts an `Idempotency-Key`; the e2e test double-clicks on purpose.
- Finding duplicates created before the fix (review before deleting anything):

```sql
SELECT a.id AS keep_id, b.id AS duplicate_id
FROM viewing_requests a JOIN viewing_requests b
  ON a.listing_id = b.listing_id AND a.phone = b.phone
 AND a.preferred_date = b.preferred_date AND b.id > a.id
 AND abs(strftime('%s', b.created_at) - strftime('%s', a.created_at)) <= 10;
```
