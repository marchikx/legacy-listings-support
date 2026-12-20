<?php
declare(strict_types=1);

// Minimal dependency-free test runner: every *Test.php file returns [name => callable].
require __DIR__ . '/../src/bootstrap.php';

function check(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function freshApi(int $listings = 25): Listings\Api
{
    $pdo = Listings\Db::connect(':memory:');
    Listings\Db::seed($pdo, $listings);
    return new Listings\Api($pdo);
}

$passed = 0;
$failed = 0;
foreach (glob(__DIR__ . '/*Test.php') as $file) {
    foreach (require $file as $name => $test) {
        try {
            $test();
            $passed++;
            echo "  ok   $name\n";
        } catch (Throwable $e) {
            $failed++;
            echo "  FAIL $name: {$e->getMessage()}\n";
        }
    }
}
echo "\nPHP tests: $passed passed, $failed failed\n";
exit($failed > 0 ? 1 : 0);
