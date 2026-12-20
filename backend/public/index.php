<?php
declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';

use Listings\Api;
use Listings\Db;
use Listings\SecurityHeaders;

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/';

if (!str_starts_with($path, '/api/')) {
    SecurityHeaders::send();
    // Static frontend build (vite build -> backend/public/dist)
    $file = realpath(__DIR__ . '/dist' . $path);
    $dist = realpath(__DIR__ . '/dist');
    if ($dist && $file && str_starts_with($file, $dist) && is_file($file)) {
        $types = ['js' => 'text/javascript', 'css' => 'text/css', 'html' => 'text/html', 'svg' => 'image/svg+xml'];
        header('Content-Type: ' . ($types[pathinfo($file, PATHINFO_EXTENSION)] ?? 'application/octet-stream'));
        readfile($file);
        return;
    }
    if ($dist && is_file($dist . '/index.html')) {
        header('Content-Type: text/html');
        readfile($dist . '/index.html');
        return;
    }
    http_response_code(404);
    echo 'Run `npm run build` first';
    return;
}

$pdo = Db::connect(getenv('LLS_DB') ?: __DIR__ . '/../data/app.sqlite');
Db::seed($pdo);

$raw = file_get_contents('php://input') ?: '';
$body = json_decode($raw, true);
$headers = function_exists('getallheaders') ? getallheaders() : [];

[$status, $payload] = (new Api($pdo))->handle(
    $_SERVER['REQUEST_METHOD'],
    $path,
    $_GET,
    is_array($body) ? $body : [],
    $headers
);

http_response_code($status);
SecurityHeaders::send(api: true);
header('Content-Type: application/json');
echo json_encode($payload, JSON_UNESCAPED_UNICODE);
