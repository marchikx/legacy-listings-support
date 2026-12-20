<?php
declare(strict_types=1);

namespace Listings;

use PDO;

/** Framework-free request handler, so the API can be tested without an HTTP server. */
final class Api
{
    public function __construct(private PDO $pdo)
    {
    }

    /** @return array{0:int,1:array} */
    public function handle(string $method, string $path, array $query = [], array $body = [], array $headers = []): array
    {
        $headers = array_change_key_case($headers, CASE_LOWER);
        if ($method === 'GET' && $path === '/api/listings') {
            return [200, (new Listings($this->pdo))->search($query)];
        }
        if ($method === 'POST' && $path === '/api/viewing-requests') {
            return (new ViewingRequests($this->pdo))->create($body, $headers);
        }
        if ($method === 'GET' && $path === '/api/viewing-requests') {
            return [200, (new ViewingRequests($this->pdo))->forListing((int) ($query['listing_id'] ?? 0))];
        }
        return [404, ['error' => 'Not found']];
    }
}
