<?php
/**
 * Authorised media gateway for maintenance attachments.
 * Files are never served directly from uploads/maintenance; access is checked per request participant.
 */
require_once __DIR__ . '/config/app.php';
$user = require_login();
$id = (int) get_str('attachment', '0');
if ($id <= 0) {
    abort_page(404, 'Image not found', 'The requested attachment does not exist.');
}

$stmt = db()->prepare(
    'SELECT a.*, r.tenant_id, p.landlord_id, ta.technician_id
     FROM request_attachments a
     JOIN maintenance_requests r ON r.id = a.request_id
     JOIN properties p ON p.id = r.property_id
     LEFT JOIN technician_assignments ta ON ta.request_id = r.id
     WHERE a.id = ?'
);
$stmt->execute([$id]);
$file = $stmt->fetch();
if (!$file) {
    abort_page(404, 'Image not found', 'The requested attachment does not exist.');
}

$userId = (int) $user['id'];
$allowed = match ($user['role']) {
    'admin' => true,
    'tenant' => (int) $file['tenant_id'] === $userId,
    'landlord' => (int) $file['landlord_id'] === $userId,
    'technician' => (int) ($file['technician_id'] ?? 0) === $userId,
    default => false,
};
if (!$allowed) {
    abort_page(403, 'Access denied', 'You do not have permission to view this attachment.');
}

$relative = ltrim(str_replace('\\', '/', $file['file_path']), '/');
$base = realpath(ROOT_PATH);
$full = realpath(ROOT_PATH . '/' . $relative);
if ($full === false || $base === false || !str_starts_with($full, $base . DIRECTORY_SEPARATOR)) {
    abort_page(404, 'Image not found', 'The attachment file is missing.');
}
// Only maintenance uploads and packaged demo images may be served here.
$allowedPrefixes = [$base . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'maintenance' . DIRECTORY_SEPARATOR, $base . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'images' . DIRECTORY_SEPARATOR];
$prefixOk = false;
foreach ($allowedPrefixes as $prefix) {
    if (str_starts_with($full, $prefix)) { $prefixOk = true; break; }
}
if (!$prefixOk || !is_file($full)) {
    abort_page(404, 'Image not found', 'The attachment file is missing.');
}

$mime = in_array($file['mime_type'], ['image/jpeg', 'image/png', 'image/webp', 'image/gif'], true) ? $file['mime_type'] : 'application/octet-stream';
$safeName = preg_replace('/[^A-Za-z0-9._-]/', '_', basename($file['original_name'] ?: 'attachment'));
header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($full));
header('Content-Disposition: inline; filename="' . $safeName . '"');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, max-age=1800');
readfile($full);
exit;
