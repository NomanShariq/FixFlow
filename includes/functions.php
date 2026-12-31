<?php
/**
 * Shared helpers: escaping, URLs, CSRF, uploads, notifications and workflow metadata.
 */
declare(strict_types=1);

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $path = ''): string
{
    if (preg_match('~^(https?:|mailto:|tel:|#)~', $path)) {
        return $path;
    }
    return BASE_URL . '/' . ltrim($path, '/');
}

function asset(string $path): string
{
    return url($path);
}

function redirect(string $path): never
{
    $location = preg_match('#^https?://#', $path) ? $path : url($path);
    header('Location: ' . $location);
    exit;
}

function flash(string $type, string $message): void
{
    $_SESSION['flashes'][] = ['type' => $type, 'message' => $message];
}

function pull_flashes(): array
{
    $flashes = $_SESSION['flashes'] ?? [];
    unset($_SESSION['flashes']);
    return $flashes;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function csrf_valid(?string $token): bool
{
    return is_string($token) && $token !== '' && hash_equals($_SESSION['csrf_token'] ?? '', $token);
}

/** Validate CSRF for normal form submissions; stops with 419 on failure. */
function require_csrf(): void
{
    $token = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);
    if (!csrf_valid(is_string($token) ? $token : null)) {
        http_response_code(419);
        if (expects_json()) {
            json_response(['ok' => false, 'message' => 'Your session expired. Refresh the page and try again.'], 419);
        }
        exit('Security check failed (419). Refresh the page and try again.');
    }
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function expects_json(): bool
{
    return str_contains(strtolower($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json')
        || str_contains(strtolower($_SERVER['CONTENT_TYPE'] ?? ''), 'application/json')
        || !empty($_SERVER['HTTP_X_REQUESTED_WITH']);
}

function json_response(array $payload, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function json_input(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || trim($raw) === '') {
        return [];
    }
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

function post_str(string $key, string $default = ''): string
{
    $value = $_POST[$key] ?? $default;
    return is_string($value) ? trim($value) : $default;
}

function get_str(string $key, string $default = ''): string
{
    $value = $_GET[$key] ?? $default;
    return is_string($value) ? trim($value) : $default;
}

function setting(string $key, string $default = ''): string
{
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        try {
            foreach (db()->query('SELECT setting_key, setting_value FROM platform_settings')->fetchAll() as $row) {
                $cache[$row['setting_key']] = $row['setting_value'];
            }
        } catch (Throwable $e) {
            error_log('Settings load failed: ' . $e->getMessage());
        }
    }
    return $cache[$key] ?? $default;
}

function categories(bool $activeOnly = true): array
{
    $sql = 'SELECT * FROM maintenance_categories ' . ($activeOnly ? 'WHERE is_active = 1 ' : '') . 'ORDER BY sort_order, name';
    return db()->query($sql)->fetchAll();
}

function log_activity(?int $userId, string $action, ?string $entityType, ?int $entityId, string $description): void
{
    try {
        $stmt = db()->prepare('INSERT INTO activity_logs (user_id, action, entity_type, entity_id, description, ip_address) VALUES (?, ?, ?, ?, ?, ?)');
        $stmt->execute([$userId, $action, $entityType, $entityId, mb_substr($description, 0, 500), $_SERVER['REMOTE_ADDR'] ?? null]);
    } catch (Throwable $e) {
        error_log('Activity log failed: ' . $e->getMessage());
    }
}

function absolute_url(string $path = ''): string
{
    $relative = url($path);
    if (preg_match('#^https?://#', $relative)) {
        return $relative;
    }
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? env('APP_URL', 'http://localhost');
    return $scheme . '://' . $host . $relative;
}

/**
 * Create an in-app notification and send an email when SMTP/mail is configured.
 */
function notify_user(int $userId, string $type, string $title, string $body, ?string $link = null): void
{
    $stmt = db()->prepare('INSERT INTO notifications (user_id, type, title, body, link) VALUES (?, ?, ?, ?, ?)');
    $stmt->execute([$userId, $type, $title, $body, $link]);

    $userStmt = db()->prepare('SELECT email, full_name, status FROM users WHERE id = ?');
    $userStmt->execute([$userId]);
    $user = $userStmt->fetch();
    if (!$user || $user['status'] !== 'active') {
        return;
    }
    if (env('SMTP_HOST', '') !== '' || env('MAIL_ENABLED', '0') === '1') {
        send_email($user['email'], 'FixFlow · ' . $title, email_template($title, "Hello {$user['full_name']},\n\n{$body}", $link ? absolute_url($link) : null));
    }
}

function unread_notification_count(int $userId): int
{
    $stmt = db()->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND read_at IS NULL');
    $stmt->execute([$userId]);
    return (int) $stmt->fetchColumn();
}

function format_date(?string $value, string $format = 'M j, Y'): string
{
    if (!$value) {
        return '—';
    }
    $ts = strtotime($value);
    return $ts ? date($format, $ts) : '—';
}

function time_ago(?string $value): string
{
    if (!$value) {
        return '—';
    }
    $ts = strtotime($value);
    if (!$ts) {
        return '—';
    }
    $diff = time() - $ts;
    if ($diff < 60) {
        return 'Just now';
    }
    if ($diff < 3600) {
        return floor($diff / 60) . 'm ago';
    }
    if ($diff < 86400) {
        return floor($diff / 3600) . 'h ago';
    }
    if ($diff < 604800) {
        return floor($diff / 86400) . 'd ago';
    }
    return date('M j, Y', $ts);
}

function money(float|int|string|null $amount): string
{
    return setting('currency_symbol', '$') . number_format((float) $amount, 2);
}

function status_meta(string $status): array
{
    return match ($status) {
        'submitted' => ['label' => 'Submitted', 'class' => 'submitted', 'icon' => 'bi-send'],
        'under_review' => ['label' => 'Under Review', 'class' => 'under-review', 'icon' => 'bi-search'],
        'approved' => ['label' => 'Approved', 'class' => 'approved', 'icon' => 'bi-check2-circle'],
        'assigned' => ['label' => 'Assigned', 'class' => 'assigned', 'icon' => 'bi-person-check'],
        'in_progress' => ['label' => 'In Progress', 'class' => 'in-progress', 'icon' => 'bi-tools'],
        'completed' => ['label' => 'Completed', 'class' => 'completed', 'icon' => 'bi-patch-check'],
        'rejected' => ['label' => 'Rejected', 'class' => 'rejected', 'icon' => 'bi-x-circle'],
        default => ['label' => ucfirst(str_replace('_', ' ', $status)), 'class' => 'submitted', 'icon' => 'bi-circle'],
    };
}

function priority_meta(string $priority): array
{
    return match ($priority) {
        'low' => ['label' => 'Low', 'class' => 'low'],
        'medium' => ['label' => 'Medium', 'class' => 'medium'],
        'high' => ['label' => 'High', 'class' => 'high'],
        'urgent' => ['label' => 'Urgent', 'class' => 'urgent'],
        default => ['label' => ucfirst($priority), 'class' => 'medium'],
    };
}

function role_label(string $role): string
{
    return match ($role) {
        'tenant' => 'Tenant',
        'landlord' => 'Landlord',
        'technician' => 'Technician',
        'admin' => 'Administrator',
        default => ucfirst($role),
    };
}

function initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    $letters = '';
    foreach (array_slice($parts, 0, 2) as $part) {
        $letters .= mb_strtoupper(mb_substr($part, 0, 1));
    }
    return $letters ?: 'FF';
}

/**
 * Fetch a request with its related records and verify the user may access it.
 * Returns null when the record does not exist OR the user is not a participant.
 */
function request_for_user(int $requestId, array $user): ?array
{
    $stmt = db()->prepare(
        'SELECT r.*, p.landlord_id, p.name AS property_name, p.address AS property_address, p.city AS property_city,
                p.image AS property_image, p.property_type, pu.unit_number,
                tu.full_name AS tenant_name, tu.email AS tenant_email, tu.phone AS tenant_phone,
                c.name AS category_name, c.slug AS category_slug, c.icon AS category_icon,
                ta.technician_id, ta.status AS assignment_status, ta.notes AS assignment_notes,
                ta.accepted_at, ta.started_at, ta.completed_at AS tech_completed_at,
                tech.full_name AS technician_name, tech.email AS technician_email, tech.phone AS technician_phone,
                lu.full_name AS landlord_name, lu.email AS landlord_email, lu.phone AS landlord_phone
         FROM maintenance_requests r
         JOIN properties p ON p.id = r.property_id
         JOIN users lu ON lu.id = p.landlord_id
         JOIN users tu ON tu.id = r.tenant_id
         LEFT JOIN property_units pu ON pu.id = r.unit_id
         LEFT JOIN maintenance_categories c ON c.id = r.category_id
         LEFT JOIN technician_assignments ta ON ta.request_id = r.id
         LEFT JOIN users tech ON tech.id = ta.technician_id
         WHERE r.id = ?'
    );
    $stmt->execute([$requestId]);
    $request = $stmt->fetch();
    if (!$request) {
        return null;
    }
    $allowed = match ($user['role']) {
        'admin' => true,
        'tenant' => (int) $request['tenant_id'] === (int) $user['id'],
        'landlord' => (int) $request['landlord_id'] === (int) $user['id'],
        'technician' => (int) ($request['technician_id'] ?? 0) === (int) $user['id'],
        default => false,
    };
    return $allowed ? $request : null;
}

/** Everyone who may take part in a request conversation. */
function request_participants(array $request): array
{
    $ids = [(int) $request['tenant_id'], (int) $request['landlord_id']];
    if (!empty($request['technician_id'])) {
        $ids[] = (int) $request['technician_id'];
    }
    return array_values(array_unique($ids));
}

/**
 * Validate and store one uploaded image. Returns metadata for the DB or null when no file was sent.
 * @throws RuntimeException for invalid uploads
 */
function handle_image_upload(string $field, string $subdir): ?array
{
    if (empty($_FILES[$field]) || ($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    $file = $_FILES[$field];
    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        $messages = [
            UPLOAD_ERR_INI_SIZE => 'The image is larger than the server upload limit.',
            UPLOAD_ERR_FORM_SIZE => 'The image is too large.',
            UPLOAD_ERR_PARTIAL => 'The image upload was interrupted. Try again.',
        ];
        throw new RuntimeException($messages[$file['error']] ?? 'The image upload failed. Try again.');
    }
    if ($file['size'] > MAX_UPLOAD_BYTES || $file['size'] <= 0) {
        throw new RuntimeException('Images must be 5 MB or smaller.');
    }
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']) ?: '';
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
    if (!isset($allowed[$mime]) || @getimagesize($file['tmp_name']) === false) {
        throw new RuntimeException('Only JPG, PNG, WebP or GIF images are accepted.');
    }
    $subdir = trim($subdir, '/');
    $dir = ROOT_PATH . '/uploads/' . $subdir;
    if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
        throw new RuntimeException('The upload folder is not writable.');
    }
    $name = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
    $relative = 'uploads/' . $subdir . '/' . $name;
    $target = ROOT_PATH . '/' . $relative;
    if (!is_uploaded_file($file['tmp_name']) || !move_uploaded_file($file['tmp_name'], $target)) {
        throw new RuntimeException('The server could not save the uploaded image.');
    }
    @chmod($target, 0644);
    return [
        'path' => $relative,
        'original_name' => mb_substr(basename((string) $file['name']), 0, 200),
        'mime_type' => $mime,
        'file_size' => (int) $file['size'],
    ];
}

function attachment_url(int $id): string
{
    return url('media.php?attachment=' . $id);
}

function property_image_url(?string $path): string
{
    return $path ? asset($path) : asset('assets/images/property-apartment.jpg');
}

/** Build a compact page range for pagination. */
function page_range(int $current, int $total, int $window = 2): array
{
    $pages = [];
    for ($i = 1; $i <= $total; $i++) {
        if ($i === 1 || $i === $total || abs($i - $current) <= $window) {
            $pages[] = $i;
        }
    }
    return $pages;
}

function brand_mark_svg(): string
{
    return '<span class="brand-mark" aria-hidden="true"><svg viewBox="0 0 32 32" fill="none"><path d="M4.5 15.8 16 6l11.5 9.8v9.7a1.5 1.5 0 0 1-1.5 1.5H6a1.5 1.5 0 0 1-1.5-1.5v-9.7Z" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/><path d="M11.5 21.5h9M11.5 17.5h6.5" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg></span>';
}

function brand_html(bool $light = false, string $href = 'index.php'): string
{
    return '<a class="brand' . ($light ? ' brand-light' : '') . '" href="' . e(url($href)) . '" aria-label="FixFlow home">' . brand_mark_svg() . '<span>FixFlow<span class="brand-dot">.</span></span></a>';
}

/** Render queued flash messages as dismissible alerts. */
function render_flashes(): void
{
    foreach (pull_flashes() as $flash) {
        $type = in_array($flash['type'], ['success', 'error', 'warning', 'info'], true) ? $flash['type'] : 'info';
        $icon = match ($type) {
            'success' => 'bi-check-circle-fill',
            'error' => 'bi-exclamation-octagon-fill',
            'warning' => 'bi-exclamation-triangle-fill',
            default => 'bi-info-circle-fill',
        };
        echo '<div class="ff-alert ' . e($type) . '" role="alert" data-autodismiss><i class="bi ' . $icon . '"></i><div>' . e($flash['message']) . '</div><button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Dismiss"></button></div>';
    }
}

function query_with(array $changes): string
{
    $query = $_GET;
    foreach ($changes as $key => $value) {
        if ($value === null || $value === '') {
            unset($query[$key]);
        } else {
            $query[$key] = $value;
        }
    }
    return http_build_query($query);
}

/** Read a non-negative page number from the query string. */
function current_page(): int
{
    return max(1, (int) get_str('page', '1'));
}
