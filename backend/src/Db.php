<?php
declare(strict_types=1);

namespace Listings;

use PDO;

final class Db
{
    public static function connect(string $path): PDO
    {
        $pdo = new PDO('sqlite:' . $path);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        self::migrate($pdo);
        return $pdo;
    }

    /** Migrations run in order and are recorded, so each one is applied once. */
    public static function migrations(): array
    {
        return [
            '001_initial' => [
                'CREATE TABLE listings (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    title TEXT NOT NULL,
                    city TEXT NOT NULL,
                    price REAL NOT NULL,
                    rooms INTEGER NOT NULL
                )',
                'CREATE TABLE viewing_requests (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    listing_id INTEGER NOT NULL REFERENCES listings(id),
                    name TEXT NOT NULL,
                    phone TEXT NOT NULL,
                    preferred_date TEXT NOT NULL,
                    created_at TEXT NOT NULL
                )',
            ],
            // INC-1: lets the API recognise a retried POST of the same form submission.
            '002_viewing_request_idempotency' => [
                'ALTER TABLE viewing_requests ADD COLUMN idempotency_key TEXT',
                'CREATE UNIQUE INDEX viewing_requests_idempotency_key ON viewing_requests (idempotency_key)',
            ],
            // Descriptions are typed by agents in the back office or copied from partner portals.
            '003_listing_descriptions' => [
                "ALTER TABLE listings ADD COLUMN description TEXT NOT NULL DEFAULT ''",
            ],
        ];
    }

    private static function migrate(PDO $pdo): void
    {
        $pdo->exec('CREATE TABLE IF NOT EXISTS migrations (name TEXT PRIMARY KEY)');
        $done = $pdo->query('SELECT name FROM migrations')->fetchAll(PDO::FETCH_COLUMN);
        foreach (self::migrations() as $name => $statements) {
            if (in_array($name, $done, true)) {
                continue;
            }
            $pdo->beginTransaction();
            foreach ($statements as $sql) {
                $pdo->exec($sql);
            }
            $pdo->prepare('INSERT INTO migrations (name) VALUES (?)')->execute([$name]);
            $pdo->commit();
        }
    }

    public static function seed(PDO $pdo, int $count = 25): void
    {
        if ((int) $pdo->query('SELECT COUNT(*) FROM listings')->fetchColumn() > 0) {
            return;
        }
        $cities = ['Málaga', 'Marbella', 'Fuengirola', 'Torremolinos', 'Benalmádena'];
        $stmt = $pdo->prepare('INSERT INTO listings (title, city, price, rooms, description) VALUES (?, ?, ?, ?, ?)');
        for ($i = 1; $i <= $count; $i++) {
            $rooms = 1 + ($i % 4);
            $stmt->execute([
                sprintf('%d-room apartment #%02d', $rooms, $i),
                $cities[$i % count($cities)],
                80000 + $i * 9500,
                $rooms,
                "Bright {$rooms}-room flat in {$cities[$i % count($cities)]}.\nWalk to shops and the beach.",
            ]);
        }
    }
}
