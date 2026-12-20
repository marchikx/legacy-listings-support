import csv

from sync.partner_export import fetch_all_listings, write_feed
from sync.tests.fake_api import FakeListingsApi


def test_exports_every_listing_when_pages_divide_evenly():
    api = FakeListingsApi(total=20)
    assert len(fetch_all_listings("http://api", per_page=10, fetch_json=api)) == 20


def test_feed_has_header_and_one_row_per_listing(tmp_path):
    items = fetch_all_listings("http://api", per_page=10, fetch_json=FakeListingsApi(total=3))
    out = tmp_path / "feed.csv"
    write_feed(items, str(out))
    rows = list(csv.DictReader(out.open(encoding="utf-8")))
    assert [r["id"] for r in rows] == ["1", "2", "3"]
