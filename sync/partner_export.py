"""Nightly export of all listings to a partner CSV feed.

Usage: python sync/partner_export.py http://127.0.0.1:8080 out/feed.csv
"""
from __future__ import annotations

import csv
import json
import sys
import urllib.request
from typing import Callable

FetchJson = Callable[[str], dict]


def http_fetch_json(url: str) -> dict:
    with urllib.request.urlopen(url, timeout=15) as resp:  # noqa: S310 - internal API
        return json.load(resp)


class IncompleteExport(RuntimeError):
    """The API returned fewer listings than it reported; the feed must not be written."""


def fetch_all_listings(base_url: str, per_page: int = 10, fetch_json: FetchJson = http_fetch_json,
                       max_pages: int = 10_000) -> list[dict]:
    # INC-3: page until a short or empty page instead of trusting total_pages,
    # then check the count against total so a partial feed never reaches partners.
    items: list[dict] = []
    total = None
    for page in range(1, max_pages + 1):
        body = fetch_json(f"{base_url}/api/listings?page={page}&per_page={per_page}")
        total = body["total"] if total is None else total
        items.extend(body["items"])
        if len(body["items"]) < per_page:
            break
    if total is not None and len(items) != total:
        raise IncompleteExport(f"got {len(items)} of {total} listings; feed not written")
    return items


def write_feed(items: list[dict], path: str) -> None:
    with open(path, "w", newline="", encoding="utf-8") as fh:
        writer = csv.DictWriter(fh, fieldnames=["id", "title", "city", "price", "rooms"])
        writer.writeheader()
        writer.writerows(items)


def main(argv: list[str]) -> int:
    base_url, out_path = argv[1], argv[2]
    items = fetch_all_listings(base_url)
    write_feed(items, out_path)
    print(f"exported {len(items)} listings to {out_path}")
    return 0


if __name__ == "__main__":
    sys.exit(main(sys.argv))
