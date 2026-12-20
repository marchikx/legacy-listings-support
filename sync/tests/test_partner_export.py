import csv
import math

import pytest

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


def test_inc3_exports_the_last_partial_page():
    # 25 listings, 10 per page: pages of 10, 10 and 5.
    api = FakeListingsApi(total=25)
    assert len(fetch_all_listings("http://api", per_page=10, fetch_json=api)) == 25


def test_inc3_does_not_trust_a_wrong_total_pages_from_the_api():
    # The PHP API used to round total_pages down (25 / 10 -> 2). The export must still get all 25.
    api = FakeListingsApi(total=25, total_pages_rounding=math.floor)
    items = fetch_all_listings("http://api", per_page=10, fetch_json=api)
    assert [i["id"] for i in items] == list(range(1, 26))


def test_inc3_refuses_to_write_a_partial_feed():
    # API says 26 but only 25 rows come back: fail loudly instead of sending partners an incomplete feed.
    api = FakeListingsApi(total=25, reported_total=26)
    with pytest.raises(Exception, match="25 of 26") as failure:
        fetch_all_listings("http://api", per_page=10, fetch_json=api)
    assert type(failure.value).__name__ == "IncompleteExport"
