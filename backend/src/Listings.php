<?php
declare(strict_types=1);

namespace Listings;

use PDO;

final class Listings
{
    public function __construct(private PDO $pdo)
    {
    }

    /** @return array{0:int,1:array} HTTP status and body */
    public function search(array $query): array
    {
        $perPage = max(1, min(50, (int) ($query['per_page'] ?? 10)));
        $page = max(1, (int) ($query['page'] ?? 1));

        $where = [];
        $params = [];
        foreach (['min_price' => '>=', 'max_price' => '<='] as $field => $operator) {
            $value = $query[$field] ?? '';
            if ($value === '') {
                continue;
            }
            // INC-2: (float) '120 000' is 120, which silently returned an empty list. Reject instead.
            if (!is_string($value) || !preg_match('/^\d{1,10}(\.\d{1,2})?$/', $value)) {
                return [422, ['error' => "$field must be a number like 120000 or 120000.50"]];
            }
            $where[] = "price $operator ?";
            $params[] = (float) $value;
        }
        $sqlWhere = $where ? 'WHERE ' . implode(' AND ', $where) : '';

        $count = $this->pdo->prepare("SELECT COUNT(*) FROM listings $sqlWhere");
        $count->execute($params);
        $total = (int) $count->fetchColumn();
        // INC-3: intdiv rounded down, so 25 listings at 10 per page reported 2 pages and hid the last 5.
        $totalPages = intdiv($total + $perPage - 1, $perPage);

        $stmt = $this->pdo->prepare(
            "SELECT id, title, city, price, rooms, description FROM listings $sqlWhere ORDER BY id LIMIT ? OFFSET ?"
        );
        $stmt->execute([...$params, $perPage, ($page - 1) * $perPage]);

        return [200, [
            'items' => $stmt->fetchAll(),
            'page' => $page,
            'per_page' => $perPage,
            'total' => $total,
            'total_pages' => $totalPages,
        ]];
    }
}
