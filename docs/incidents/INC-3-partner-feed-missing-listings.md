# INC-3 · New listings never reach the partner portal

Reproduced support case (typical for listing platforms, not taken from a client).

## What the user saw
An agent added a listing; it was on the site but never appeared on the partner portal fed by the nightly export. Older listings were fine. On the site itself the last page of results was unreachable: no page button for it.

## How to reproduce
1. 25 listings, `GET /api/listings?per_page=10` returns `total: 25, total_pages: 2`.
2. `python sync/partner_export.py http://127.0.0.1:8080 out/feed.csv` reports `exported 20 listings`.
3. Listings 21–25 (the newest) are missing from the feed and from the page buttons.

Tests that reproduce it: `INC-3` cases in `backend/tests/ListingsTest.php` and `sync/tests/test_partner_export.py`.

## Root cause
- **PHP:** `total_pages = intdiv(total, per_page)` rounds down, so a last partial page is never announced. The bug hides whenever the count is an exact multiple of 10, which is why it came and went.
- **Python:** the export looped `range(2, total_pages + 1)` and trusted that number, with no check of how many rows it actually got. It finished "successfully" with a partial feed.

## Fix
- PHP: ceiling division, `intdiv(total + per_page - 1, per_page)`; 20 listings still give 2 pages, not 3.
- Python: page until a short page arrives instead of trusting `total_pages`, then compare the count with `total`. A mismatch raises `IncompleteExport` and no feed is written, so partners keep yesterday's full feed instead of today's partial one.

## Preventing a repeat
- Every export checks "rows received == total reported" before writing anything.
- Tests cover both 25 (partial last page) and 20 (exact multiple) listings, plus a wrong `total_pages` from the API.
