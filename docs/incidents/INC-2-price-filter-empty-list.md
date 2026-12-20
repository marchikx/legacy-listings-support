# INC-2 · "Max price 120 000" shows no listings

Reproduced support case (typical for listing platforms, not taken from a client).

## What the user saw
A visitor typed `120 000` into **Max price** and got "0 listings", although several flats cost less. Typing `120000` worked, so the report looked random.

## How to reproduce
1. Type `120 000` (or `250.000`, Spanish style) into **Max price**, press **Apply**.
2. The request is `max_price=120`, and the list is empty.
3. Calling the API directly with `max_price=120%20000` also returns `200` with `total: 0`.

Tests that reproduce it: `frontend/tests/PriceFilter.test.js`, `INC-2` cases in `backend/tests/ListingsTest.php`.

## Root cause
Each layer quietly guessed:
- **Vue:** `parseInt('120 000')` stops at the space and returns `120`; `parseInt('250.000')` returns `250`.
- **PHP:** `(float) '120 000'` is `120` too, so a malformed value became a valid, wrong filter instead of an error.

## Fix
- Vue: `frontend/src/price.js` reads spaces, non-breaking spaces, `€`, thousands separators (`250.000`, `250,000`, `1.250.000`) and decimal commas (`99,5`). Text that is not a price shows "Enter a price in euros" and does not search.
- PHP: `min_price` / `max_price` must match `^\d{1,10}(\.\d{1,2})?$`, otherwise `422` with the field name. A bad value can no longer turn into a silent empty result.

## Preventing a repeat
- Numeric query parameters are validated, never cast; casting hides the bug from both the user and the logs.
- Known ambiguity, kept on purpose: `1,250` is read as 1 250 (thousands), because prices with three decimal digits do not exist.
