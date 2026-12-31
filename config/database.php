<?php
/**
 * PDO connection factory. All queries in FixFlow use prepared statements.
 */
declare(strict_types=1);

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $host = env('DB_HOST', '127.0.0.1');
    $port = env('DB_PORT', '3306');
    $name = env('DB_NAME', 'fixflow_db');
    $user = env('DB_USER', 'root');
    $pass = env('DB_PASS', '');
    $dsn = "mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4";

    try {
        $pdo = new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_STRINGIFY_FETCHES => false,
        ]);
    } catch (PDOException $e) {
        error_log('FixFlow database connection failed: ' . $e->getMessage());
        if (PHP_SAPI === 'cli') {
            fwrite(STDERR, "Database connection failed. Check .env and make sure MySQL is running.\n");
            exit(1);
        }
        http_response_code(503);
        $safe = htmlspecialchars(env('APP_DEBUG', '0') === '1' ? $e->getMessage() : 'Please check config/.env and confirm MySQL is running.', ENT_QUOTES, 'UTF-8');
        echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>FixFlow · Database unavailable</title><style>body{font-family:system-ui,sans-serif;background:#F5F0E7;color:#25352F;display:grid;place-items:center;min-height:100vh;margin:0}.box{max-width:560px;background:#fff;padding:40px;border-radius:18px;border:1px solid #e6e1d7;box-shadow:0 18px 50px rgba(18,61,50,.08)}h1{font-size:24px;margin:0 0 12px;color:#123D32}p{line-height:1.6;margin:0 0 14px}code{background:#F5F0E7;padding:2px 6px;border-radius:5px}</style></head><body><div class="box"><h1>FixFlow cannot reach the database</h1><p>Import <code>database/fixflow.sql</code> and confirm the values in your <code>.env</code> file.</p><p style="color:#748078">' . $safe . '</p></div></body></html>';
        exit;
    }

    return $pdo;
}
