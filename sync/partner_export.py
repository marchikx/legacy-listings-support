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


def fetch_all_listings(base_url: str, per_page: int = 10, fetch_json: FetchJson = http_fetch_json) -> list[dict]:
    first = fetch_json(f"{base_url}/api/listings?page=1&per_page={per_page}")
    items = list(first["items"])
    for page in range(2, first["total_pages"] + 1):
        items.extend(fetch_json(f"{base_url}/api/listings?page={page}&per_page={per_page}")["items"])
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
