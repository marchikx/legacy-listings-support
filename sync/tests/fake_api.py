"""In-memory stand-in for GET /api/listings, with the same paging maths as the PHP backend."""
from __future__ import annotations

import math
from urllib.parse import parse_qs, urlparse


class FakeListingsApi:
    def __init__(self, total: int, total_pages_rounding=math.ceil, reported_total: int | None = None):
        self.rows = [{"id": i, "title": f"Listing {i}", "city": "Málaga", "price": 80000 + i * 9500, "rooms": 2}
                     for i in range(1, total + 1)]
        self.rounding = total_pages_rounding
        self.reported_total = reported_total
        self.calls: list[str] = []

    def __call__(self, url: str) -> dict:
        self.calls.append(url)
        q = parse_qs(urlparse(url).query)
        page, per_page = int(q["page"][0]), int(q["per_page"][0])
        start = (page - 1) * per_page
        return {
            "items": self.rows[start:start + per_page],
            "page": page,
            "per_page": per_page,
            "total": self.reported_total if self.reported_total is not None else len(self.rows),
            "total_pages": int(self.rounding(len(self.rows) / per_page)),
        }
