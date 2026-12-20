<?php
declare(strict_types=1);

namespace Listings;

use PDO;

final class Listings
{
    public function __construct(private PDO $pdo)
    {
    }

    public function search(array $query): array
    {
        $perPage = max(1, min(50, (int) ($query['per_page'] ?? 10)));
        $page = max(1, (int) ($query['page'] ?? 1));

        $where = [];
        $params = [];
        if (isset($query['min_price']) && $query['min_price'] !== '') {
            $where[] = 'price >= ?';
            $params[] = (float) $query['min_price'];
        }
        if (isset($query['max_price']) && $query['max_price'] !== '') {
            $where[] = 'price <= ?';
            $params[] = (float) $query['max_price'];
        }
        $sqlWhere = $where ? 'WHERE ' . implode(' AND ', $where) : '';

        $count = $this->pdo->prepare("SELECT COUNT(*) FROM listings $sqlWhere");
        $count->execute($params);
        $total = (int) $count->fetchColumn();
        $totalPages = intdiv($total, $perPage);

        $stmt = $this->pdo->prepare(
            "SELECT id, title, city, price, rooms FROM listings $sqlWhere ORDER BY id LIMIT ? OFFSET ?"
        );
        $stmt->execute([...$params, $perPage, ($page - 1) * $perPage]);

        return [
            'items' => $stmt->fetchAll(),
            'page' => $page,
            'per_page' => $perPage,
            'total' => $total,
            'total_pages' => $totalPages,
        ];
    }
}
