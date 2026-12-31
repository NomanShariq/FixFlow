<?php
/**
 * Session authentication and role-based access control.
 */
declare(strict_types=1);

function current_user(): ?array
{
    static $cached = false;
    static $user = null;
    if ($cached === true) {
        return $user;
    }
    $cached = true;
    $id = (int) ($_SESSION['user_id'] ?? 0);
    if ($id <= 0) {
        return null;
    }
    $stmt = db()->prepare('SELECT id, full_name, email, phone, role, avatar, status, last_login_at, created_at FROM users WHERE id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if (!$row || $row['status'] !== 'active') {
        unset($_SESSION['user_id'], $_SESSION['role']);
        $user = null;
        return null;
    }
    $user = $row;
    return $user;
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

function has_role(string|array $roles): bool
{
    $user = current_user();
    if (!$user) {
        return false;
    }
    $roles = (array) $roles;
    return in_array($user['role'], $roles, true);
}

function dashboard_url(?string $role = null): string
{
    $role = $role ?? (current_user()['role'] ?? '');
    return match ($role) {
        'tenant' => url('tenant/dashboard.php'),
        'landlord' => url('landlord/dashboard.php'),
        'technician' => url('technician/dashboard.php'),
        'admin' => url('admin/dashboard.php'),
        default => url('login.php'),
    };
}

function require_login(): array
{
    $user = current_user();
    if (!$user) {
        flash('warning', 'Please sign in to continue.');
        redirect('login.php');
    }
    return $user;
}

function require_guest(): void
{
    if (is_logged_in()) {
        redirect(dashboard_url());
    }
}

/** Enforce role access on the server. Redirects unauthorized users safely. */
function require_role(string|array $roles): array
{
    $user = require_login();
    $roles = (array) $roles;
    if (!in_array($user['role'], $roles, true)) {
        http_response_code(403);
        flash('error', 'You do not have permission to open that page.');
        redirect(dashboard_url($user['role']));
    }
    return $user;
}

/** Render a clean error page and stop. */
function abort_page(int $code, string $title, string $message): never
{
    http_response_code($code);
    $safeTitle = e($title);
    $safeMessage = e($message);
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>' . $safeTitle . ' · FixFlow</title><link rel="stylesheet" href="' . e(asset('assets/css/style.css')) . '"></head><body class="error-body"><main class="error-card"><div class="brand-mark brand-mark-lg">F</div><p class="eyebrow">Error ' . $code . '</p><h1>' . $safeTitle . '</h1><p>' . $safeMessage . '</p><a class="btn btn-brand" href="' . e(is_logged_in() ? dashboard_url() : url('index.php')) . '">' . (is_logged_in() ? 'Back to dashboard' : 'Back to home') . '</a></main></body></html>';
    exit;
}

function login_attempt(string $email, string $password): array
{
    $attempts = $_SESSION['login_attempts'] ?? ['count' => 0, 'first' => time()];
    if (time() - (int) $attempts['first'] > 600) {
        $attempts = ['count' => 0, 'first' => time()];
    }
    if ((int) $attempts['count'] >= 6) {
        return ['ok' => false, 'message' => 'Too many sign-in attempts. Please wait a few minutes and try again.'];
    }

    $stmt = db()->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
    $stmt->execute([strtolower(trim($email))]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        $attempts['count'] = (int) $attempts['count'] + 1;
        $_SESSION['login_attempts'] = $attempts;
        return ['ok' => false, 'message' => 'The email or password is not correct.'];
    }
    if ($user['status'] !== 'active') {
        return ['ok' => false, 'message' => 'This account is inactive. Contact the FixFlow administrator for help.'];
    }

    if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
        $rehash = db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
        $rehash->execute([password_hash($password, PASSWORD_DEFAULT), $user['id']]);
    }

    session_regenerate_id(true);
    unset($_SESSION['login_attempts']);
    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['role'] = $user['role'];
    $_SESSION['login_time'] = time();

    db()->prepare('UPDATE users SET last_login_at = NOW() WHERE id = ?')->execute([$user['id']]);
    log_activity((int) $user['id'], 'auth.login', 'user', (int) $user['id'], $user['full_name'] . ' signed in.');

    return ['ok' => true, 'user' => $user];
}

function logout_user(): void
{
    $user = current_user();
    if ($user) {
        log_activity((int) $user['id'], 'auth.logout', 'user', (int) $user['id'], $user['full_name'] . ' signed out.');
    }
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
}
