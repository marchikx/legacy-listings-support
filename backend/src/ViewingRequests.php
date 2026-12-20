<?php
declare(strict_types=1);

namespace Listings;

use PDO;

final class ViewingRequests
{
    public function __construct(private PDO $pdo)
    {
    }

    /** @return array{0:int,1:array} HTTP status and body */
    public function create(array $body, array $headers): array
    {
        foreach (['listing_id', 'name', 'phone', 'preferred_date'] as $field) {
            if (!isset($body[$field]) || trim((string) $body[$field]) === '') {
                return [422, ['error' => "Field '$field' is required"]];
            }
        }
        $stmt = $this->pdo->prepare(
            'INSERT INTO viewing_requests (listing_id, name, phone, preferred_date, created_at)
             VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            (int) $body['listing_id'],
            trim((string) $body['name']),
            trim((string) $body['phone']),
            (string) $body['preferred_date'],
            gmdate('c'),
        ]);
        return [201, ['id' => (int) $this->pdo->lastInsertId()]];
    }

    public function forListing(int $listingId): array
    {
        $stmt = $this->pdo->prepare('SELECT id, name, preferred_date FROM viewing_requests WHERE listing_id = ? ORDER BY id');
        $stmt->execute([$listingId]);
        $items = $stmt->fetchAll();
        return ['count' => count($items), 'items' => $items];
    }
}
