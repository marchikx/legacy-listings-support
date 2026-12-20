<?php
declare(strict_types=1);

return [
    'listings: first page has per_page items' => function () {
        [$status, $body] = freshApi(25)->handle('GET', '/api/listings', ['per_page' => '10']);
        check($status === 200, "status $status");
        check(count($body['items']) === 10, 'expected 10 items');
        check($body['total'] === 25, 'expected total 25');
    },
    'listings: price range filters numerically' => function () {
        [, $body] = freshApi(25)->handle('GET', '/api/listings', ['min_price' => '100000', 'max_price' => '120000', 'per_page' => '50']);
        foreach ($body['items'] as $item) {
            check($item['price'] >= 100000 && $item['price'] <= 120000, 'price out of range: ' . $item['price']);
        }
        check($body['total'] === 2, 'expected 2 listings, got ' . $body['total']);
    },
    'INC-2: a price the API cannot read is rejected, not silently cast' => function () {
        foreach (['120 000', '120,5', 'abc', '1e9'] as $bad) {
            [$status, $body] = freshApi()->handle('GET', '/api/listings', ['max_price' => $bad]);
            check($status === 422, "max_price '$bad' returned $status, expected 422");
            check(str_contains($body['error'] ?? '', 'max_price'), "error must name the field for '$bad'");
        }
    },
    'INC-2: plain and decimal prices still work' => function () {
        [$status, $body] = freshApi()->handle('GET', '/api/listings', ['max_price' => '99000.50', 'per_page' => '50']);
        check($status === 200, "status $status");
        check($body['total'] === 2, 'expected 2 listings (89 500 and 99 000), got ' . $body['total']);
    },
];
