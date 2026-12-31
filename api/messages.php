<?php
/** Secure request-linked messaging API. */
declare(strict_types=1);
require_once __DIR__ . '/../config/app.php';

$user = current_user();
if (!$user) {
    json_response(['ok' => false, 'message' => 'Please sign in.'], 401);
}
$userId = (int) $user['id'];

function message_participants(array $request): array
{
    $ids = request_participants($request);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt = db()->prepare("SELECT id, full_name, role FROM users WHERE id IN ($placeholders) ORDER BY FIELD(role, 'landlord', 'tenant', 'technician', 'admin'), full_name");
    $stmt->execute($ids);
    return $stmt->fetchAll();
}

function fetch_thread(int $requestId, int $userId): ?array
{
    db()->prepare('UPDATE messages SET read_at = NOW() WHERE request_id = ? AND receiver_id = ? AND read_at IS NULL')->execute([$requestId, $userId]);
    $stmt = db()->prepare('SELECT m.id, m.request_id, m.sender_id, m.receiver_id, m.body, m.read_at, m.created_at, s.full_name AS sender_name, s.role AS sender_role, r.full_name AS receiver_name FROM messages m JOIN users s ON s.id = m.sender_id JOIN users r ON r.id = m.receiver_id WHERE m.request_id = ? ORDER BY m.created_at ASC, m.id ASC');
    $stmt->execute([$requestId]);
    $messages = [];
    foreach ($stmt->fetchAll() as $row) {
        $messages[] = [
            'id' => (int) $row['id'],
            'sender_id' => (int) $row['sender_id'],
            'receiver_id' => (int) $row['receiver_id'],
            'sender_name' => $row['sender_name'],
            'sender_role' => $row['sender_role'],
            'receiver_name' => $row['receiver_name'],
            'body' => $row['body'],
            'mine' => (int) $row['sender_id'] === $userId,
            'read' => $row['read_at'] !== null,
            'created_at' => $row['created_at'],
            'time_ago' => time_ago($row['created_at']),
            'time' => date('M j, g:i A', strtotime($row['created_at'])),
        ];
    }
    return $messages;
}

if (is_post()) {
    require_csrf();
    $input = json_input();
    $action = $input['action'] ?? 'send';
    $requestId = (int) ($input['request_id'] ?? 0);
    $request = request_for_user($requestId, $user);
    if (!$request) {
        json_response(['ok' => false, 'message' => 'Conversation not found or access denied.'], 403);
    }

    if ($action === 'send') {
        $receiverId = (int) ($input['receiver_id'] ?? 0);
        $body = trim((string) ($input['body'] ?? ''));
        if (!in_array($receiverId, request_participants($request), true) || $receiverId === $userId) {
            json_response(['ok' => false, 'message' => 'You can only message people on this maintenance request.'], 403);
        }
        if ($body === '' || mb_strlen($body) > 2000) {
            json_response(['ok' => false, 'message' => 'Write a message between 1 and 2,000 characters.'], 422);
        }
        $stmt = db()->prepare('INSERT INTO messages (request_id, sender_id, receiver_id, body) VALUES (?, ?, ?, ?)');
        $stmt->execute([$requestId, $userId, $receiverId, $body]);
        $messageId = (int) db()->lastInsertId();

        $preview = mb_strlen($body) > 110 ? rtrim(mb_substr($body, 0, 107)) . '...' : $body;
        notify_user($receiverId, 'message', 'New message from ' . $user['full_name'], $preview, 'messages.php?request=' . $requestId);
        log_activity($userId, 'message.sent', 'request', $requestId, $user['full_name'] . ' sent a message on request #' . $requestId . '.');

        json_response(['ok' => true, 'messages' => fetch_thread($requestId, $userId)]);
    }

    if ($action === 'mark_read') {
        db()->prepare('UPDATE messages SET read_at = NOW() WHERE request_id = ? AND receiver_id = ? AND read_at IS NULL')->execute([$requestId, $userId]);
        json_response(['ok' => true, 'messages' => fetch_thread($requestId, $userId)]);
    }
    json_response(['ok' => false, 'message' => 'Unknown message action.'], 422);
}

$action = $_GET['action'] ?? 'threads';
if ($action === 'thread') {
    $requestId = (int) ($_GET['request_id'] ?? 0);
    $request = request_for_user($requestId, $user);
    if (!$request) {
        json_response(['ok' => false, 'message' => 'Conversation not found or access denied.'], 403);
    }
    json_response([
        'ok' => true,
        'request' => ['id' => $requestId, 'title' => $request['title'], 'status' => $request['status'], 'status_label' => status_meta($request['status'])['label'], 'property_name' => $request['property_name']],
        'participants' => message_participants($request),
        'messages' => fetch_thread($requestId, $userId),
    ]);
}

// Thread list: only requests where the current user is a participant.
$sql = "SELECT r.id, r.title, r.status, r.created_at, p.name AS property_name,
        (SELECT m.body FROM messages m WHERE m.request_id = r.id ORDER BY m.id DESC LIMIT 1) AS last_body,
        (SELECT m.created_at FROM messages m WHERE m.request_id = r.id ORDER BY m.id DESC LIMIT 1) AS last_at,
        (SELECT u.full_name FROM messages m JOIN users u ON u.id = m.sender_id WHERE m.request_id = r.id ORDER BY m.id DESC LIMIT 1) AS last_sender,
        (SELECT COUNT(*) FROM messages m WHERE m.request_id = r.id AND m.receiver_id = ? AND m.read_at IS NULL) AS unread
        FROM maintenance_requests r
        JOIN properties p ON p.id = r.property_id
        LEFT JOIN technician_assignments ta ON ta.request_id = r.id
        WHERE r.tenant_id = ? OR p.landlord_id = ? OR ta.technician_id = ?
        ORDER BY (last_at IS NULL), last_at DESC, r.created_at DESC";
$stmt = db()->prepare($sql);
$stmt->execute([$userId, $userId, $userId, $userId]);
$threads = [];
foreach ($stmt->fetchAll() as $row) {
    $threads[] = [
        'id' => (int) $row['id'],
        'title' => $row['title'],
        'status' => $row['status'],
        'status_label' => status_meta($row['status'])['label'],
        'property_name' => $row['property_name'],
        'last_body' => $row['last_body'] ?: 'No messages yet. Start the conversation.',
        'last_at' => $row['last_at'],
        'last_time' => $row['last_at'] ? time_ago($row['last_at']) : time_ago($row['created_at']),
        'last_sender' => $row['last_sender'],
        'unread' => (int) $row['unread'],
    ];
}
json_response(['ok' => true, 'threads' => $threads]);
