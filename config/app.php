<?php
/**
 * FixFlow application bootstrap.
 * Loads environment values, starts a hardened session and defines URL helpers.
 */
declare(strict_types=1);

define('ROOT_PATH', dirname(__DIR__));

/** Minimal .env loader (no third-party dependency required). */
function load_env_file(string $path): void
{
    if (!is_file($path)) {
        return;
    }
    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
            continue;
        }
        [$key, $value] = explode('=', $line, 2);
        $key = trim($key);
        $value = trim($value);
        if (preg_match('/^"(.*)"$/', $value, $m) || preg_match("/^'(.*)'$/", $value, $m)) {
            $value = $m[1];
        }
        if ($key !== '' && getenv($key) === false) {
            putenv($key . '=' . $value);
            $_ENV[$key] = $value;
            $_SERVER[$key] = $value;
        }
    }
}

function env(string $key, string $default = ''): string
{
    $value = getenv($key);
    return ($value === false || $value === '') ? $default : (string) $value;
}

load_env_file(ROOT_PATH . '/.env');

date_default_timezone_set(env('APP_TIMEZONE', 'UTC'));
error_reporting(E_ALL);
ini_set('display_errors', env('APP_DEBUG', '0') === '1' ? '1' : '0');
ini_set('log_errors', '1');

if (PHP_SAPI !== 'cli' && session_status() !== PHP_SESSION_ACTIVE) {
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    session_name('fixflow_session');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $secure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_start();
}

/**
 * Detect the public base path (works at web root and in /fixflow on XAMPP).
 */
function detect_base_url(): string
{
    $configured = rtrim(env('APP_URL', ''), '/');
    if ($configured !== '') {
        return $configured;
    }
    if (PHP_SAPI === 'cli' || empty($_SERVER['SCRIPT_NAME'])) {
        return '';
    }
    $dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));
    $leaf = basename($dir);
    if (in_array($leaf, ['api', 'tenant', 'landlord', 'technician', 'admin'], true)) {
        $dir = dirname($dir);
    }
    $dir = rtrim($dir, '/');
    return $dir === '.' ? '' : $dir;
}

define('BASE_URL', detect_base_url());
define('APP_NAME', 'FixFlow');
define('APP_TAGLINE', 'Property Maintenance, Simplified.');
define('APP_VERSION', '1.0.0');
define('MAX_UPLOAD_BYTES', 5 * 1024 * 1024);

require_once __DIR__ . '/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/mailer.php';
