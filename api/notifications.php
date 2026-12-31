<?php
/** Database-backed notifications API. */
declare(strict_types=1);
require_once __DIR__ . '/../config/app.php';

$user = current_user();
if (!$user) {
    json_response(['ok' => false, 'message' => 'Please sign in.'], 401);
}
$userId = (int) $user['id'];

if (is_post()) {
    require_csrf();
    $input = json_input();
    $action = $input['action'] ?? '';

    if ($action === 'mark_read') {
        $id = (int) ($input['id'] ?? 0);
        $stmt = db()->prepare('UPDATE notifications SET read_at = NOW() WHERE id = ? AND user_id = ? AND read_at IS NULL');
        $stmt->execute([$id, $userId]);
        json_response(['ok' => true, 'unread' => unread_notification_count($userId)]);
    }
    if ($action === 'mark_all') {
        $stmt = db()->prepare('UPDATE notifications SET read_at = NOW() WHERE user_id = ? AND read_at IS NULL');
        $stmt->execute([$userId]);
        json_response(['ok' => true, 'unread' => 0]);
    }
    json_response(['ok' => false, 'message' => 'Unknown notification action.'], 422);
}

$limit = min(30, max(1, (int) ($_GET['limit'] ?? 15)));
$stmt = db()->prepare('SELECT id, type, title, body, link, read_at, created_at FROM notifications WHERE user_id = ? ORDER BY created_at DESC, id DESC LIMIT ' . $limit);
$stmt->execute([$userId]);
$items = [];
foreach ($stmt->fetchAll() as $row) {
    $items[] = [
        'id' => (int) $row['id'],
        'type' => $row['type'],
        'title' => $row['title'],
        'body' => $row['body'],
        'link' => $row['link'] ? url($row['link']) : null,
        'read' => $row['read_at'] !== null,
        'created_at' => $row['created_at'],
        'time_ago' => time_ago($row['created_at']),
    ];
}
json_response(['ok' => true, 'unread' => unread_notification_count($userId), 'items' => $items]);
