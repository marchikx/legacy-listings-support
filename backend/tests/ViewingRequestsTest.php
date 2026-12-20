<?php
declare(strict_types=1);

const VALID_REQUEST = ['listing_id' => 1, 'name' => 'Ana', 'phone' => '+34 600 000 000', 'preferred_date' => '2027-01-10'];

return [
    'viewing request: valid request is stored' => function () {
        $api = freshApi();
        [$status, $body] = $api->handle('POST', '/api/viewing-requests', [], VALID_REQUEST);
        check($status === 201, "status $status");
        [, $list] = $api->handle('GET', '/api/viewing-requests', ['listing_id' => '1']);
        check($list['count'] === 1, 'expected 1 stored request');
    },
    'viewing request: missing phone is rejected' => function () {
        [$status] = freshApi()->handle('POST', '/api/viewing-requests', [], ['phone' => ''] + VALID_REQUEST);
        check($status === 422, "status $status");
    },
    'INC-1: a repeated POST with the same Idempotency-Key stores one request' => function () {
        $api = freshApi();
        $headers = ['Idempotency-Key' => 'b3c1f0e2-7d4a-4c2e-9a51-0f6d2e8a1c77'];
        [$first, $a] = $api->handle('POST', '/api/viewing-requests', [], VALID_REQUEST, $headers);
        [$second, $b] = $api->handle('POST', '/api/viewing-requests', [], VALID_REQUEST, $headers);
        [, $list] = $api->handle('GET', '/api/viewing-requests', ['listing_id' => '1']);
        check($list['count'] === 1, 'expected 1 stored request, got ' . $list['count']);
        check($first === 201 && $second === 200, "statuses $first/$second, expected 201/200");
        check($a['id'] === $b['id'], 'retry must return the original request id');
    },
    'INC-1: different keys are different requests' => function () {
        $api = freshApi();
        $api->handle('POST', '/api/viewing-requests', [], VALID_REQUEST, ['Idempotency-Key' => 'key-a-0000000001']);
        $api->handle('POST', '/api/viewing-requests', [], VALID_REQUEST, ['Idempotency-Key' => 'key-b-0000000002']);
        [, $list] = $api->handle('GET', '/api/viewing-requests', ['listing_id' => '1']);
        check($list['count'] === 2, 'expected 2 stored requests, got ' . $list['count']);
    },
];
