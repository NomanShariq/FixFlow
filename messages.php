<?php
require_once __DIR__ . '/config/app.php';
$user = require_login();
$userId = (int) $user['id'];
$selectedId = (int) get_str('request', '0');
$selected = null;

if ($selectedId > 0) {
    $selected = request_for_user($selectedId, $user);
    if (!$selected) {
        flash('error', 'That conversation was not found or you do not have access to it.');
        redirect('messages.php');
    }
    db()->prepare('UPDATE messages SET read_at = NOW() WHERE request_id = ? AND receiver_id = ? AND read_at IS NULL')->execute([$selectedId, $userId]);
}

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
$threads = $stmt->fetchAll();

$recipients = [];
$messages = [];
if ($selected) {
    $ids = request_participants($selected);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $pStmt = db()->prepare("SELECT id, full_name, role FROM users WHERE id IN ($placeholders) ORDER BY FIELD(role, 'landlord', 'tenant', 'technician', 'admin'), full_name");
    $pStmt->execute($ids);
    foreach ($pStmt->fetchAll() as $p) {
        if ((int) $p['id'] !== $userId) { $recipients[] = $p; }
    }
    $mStmt = db()->prepare('SELECT m.*, s.full_name AS sender_name, s.role AS sender_role FROM messages m JOIN users s ON s.id = m.sender_id WHERE m.request_id = ? ORDER BY m.created_at ASC, m.id ASC');
    $mStmt->execute([$selectedId]);
    $messages = $mStmt->fetchAll();
}

$pageTitle = 'Messages · FixFlow';
$activePage = 'messages';
$topbarTitle = 'Messages';
$topbarCrumb = role_label($user['role']) . ' workspace';
$pageScripts = ['messages'];
include __DIR__ . '/includes/app_header.php';
?>
<div class="page-head">
  <div><h1>Messages</h1><p>Secure conversations linked to maintenance requests. You only see threads you take part in.</p></div>
</div>

<div class="messenger" id="messenger" data-request="<?= (int) $selectedId ?>" data-me="<?= $userId ?>">
  <aside class="messenger-list" aria-label="Conversations">
    <div class="messenger-list-head"><h2>Conversations</h2><p><?= count($threads) ?> request thread<?= count($threads) === 1 ? '' : 's' ?></p></div>
    <div class="messenger-threads">
      <?php if (!$threads): ?>
        <div class="empty-state empty-state-sm"><div class="empty-icon"><i class="bi bi-chat-square-dots"></i></div><h3>No conversations</h3><p>Once you are linked to a maintenance request, its conversation will appear here.</p></div>
      <?php else: foreach ($threads as $t): ?>
        <a class="thread-item<?= (int) $t['id'] === $selectedId ? ' active' : '' ?>" href="<?= e(url('messages.php?request=' . (int) $t['id'])) ?>">
          <div class="thread-item-top"><strong><?= e($t['title']) ?></strong><?php if ((int) $t['unread'] > 0): ?><span class="thread-unread"><?= (int) $t['unread'] ?></span><?php endif; ?></div>
          <p><?= $t['last_body'] ? e($t['last_body']) : 'No messages yet. Start the conversation.' ?></p>
          <span class="thread-meta"><i class="bi bi-buildings me-1"></i><?= e($t['property_name']) ?> · <?= $t['last_at'] ? e(time_ago($t['last_at'])) : 'New thread' ?><?= $t['last_sender'] ? ' · ' . e($t['last_sender']) : '' ?></span>
        </a>
      <?php endforeach; endif; ?>
    </div>
  </aside>

  <section class="messenger-chat" aria-label="Conversation">
    <?php if (!$selected): ?>
      <div class="chat-empty"><div><i class="bi bi-chat-square-heart"></i><strong>Choose a conversation</strong><span>Select a maintenance request on the left to read messages and reply.</span></div></div>
    <?php else: ?>
      <div class="chat-head">
        <div><h3><?= e($selected['title']) ?></h3><p><i class="bi bi-buildings me-1"></i><?= e($selected['property_name']) ?><?= $selected['unit_number'] ? ', Unit ' . e($selected['unit_number']) : '' ?> · Request #<?= $selectedId ?> · <span class="status-pill <?= e(status_meta($selected['status'])['class']) ?>"><?= e(status_meta($selected['status'])['label']) ?></span></p></div>
        <a href="<?= e(url('request.php?id=' . $selectedId)) ?>" class="btn btn-soft btn-sm">View request <i class="bi bi-arrow-right"></i></a>
      </div>
      <div class="chat-messages" id="chatMessages" aria-live="polite">
        <?php if (!$messages): ?>
          <div class="chat-empty"><div><i class="bi bi-chat-heart"></i><strong>No messages yet</strong><span>Start the conversation about this maintenance request.</span></div></div>
        <?php else: $lastDay = ''; foreach ($messages as $m): $day = date('M j, Y', strtotime($m['created_at'])); if ($day !== $lastDay): $lastDay = $day; ?><div class="chat-day"><?= e($day) ?></div><?php endif; $mine = (int) $m['sender_id'] === $userId; ?>
          <div class="chat-bubble-wrap<?= $mine ? ' mine' : '' ?>">
            <span class="chat-sender"><?= $mine ? 'You' : e($m['sender_name']) . ' · ' . e(role_label($m['sender_role'])) ?></span>
            <div class="chat-bubble"><?= e($m['body']) ?></div>
            <span class="chat-time"><?= e(date('M j, g:i A', strtotime($m['created_at']))) ?><?= $mine ? ' · <i class="bi ' . ($m['read_at'] ? 'bi-check2-all' : 'bi-check2') . '"></i> ' . ($m['read_at'] ? 'Read' : 'Sent') : '' ?></span>
          </div>
        <?php endforeach; endif; ?>
      </div>
      <div class="chat-composer">
        <div id="chatError" class="form-error mb-1" role="alert"></div>
        <?php if (!$recipients): ?>
          <div class="ff-alert info mb-0"><i class="bi bi-eye"></i><div>You can read this conversation, but only its tenant, landlord and assigned technician can send messages.</div></div>
        <?php else: ?>
          <form id="chatForm" method="post" action="<?= e(url('messages.php?request=' . $selectedId)) ?>" novalidate>
            <?= csrf_field() ?>
            <div class="chat-composer-row mb-2">
              <label for="chatRecipient">To</label>
              <select id="chatRecipient" name="receiver_id" class="form-select" required>
                <?php foreach ($recipients as $r): ?><option value="<?= (int) $r['id'] ?>"><?= e($r['full_name']) ?> · <?= e(role_label($r['role'])) ?></option><?php endforeach; ?>
              </select>
              <span class="ms-auto d-none d-sm-inline" style="font-size:.68rem;color:var(--muted)">Enter to send · Shift+Enter for a new line</span>
            </div>
            <div class="chat-composer-row">
              <label class="visually-hidden" for="chatBody">Message</label>
              <textarea id="chatBody" name="body" class="form-control" rows="1" maxlength="2000" placeholder="Write a message about this request…" required></textarea>
              <button type="submit" id="chatSend" class="btn btn-brand" aria-label="Send message"><i class="bi bi-send"></i></button>
            </div>
          </form>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  </section>
</div>
<?php include __DIR__ . '/includes/app_footer.php'; ?>
