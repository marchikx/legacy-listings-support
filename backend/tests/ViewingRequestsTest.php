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
];
