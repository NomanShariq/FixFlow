<?php
require_once __DIR__ . '/config/app.php';
$user = require_login();
$userId = (int) $user['id'];
$page = current_page();
$perPage = 12;
$total = unread_notification_count($userId); // replaced below with all count
$countStmt = db()->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ?');
$countStmt->execute([$userId]);
$total = (int) $countStmt->fetchColumn();
$totalPages = max(1, (int) ceil($total / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;
$stmt = db()->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC, id DESC LIMIT $perPage OFFSET $offset");
$stmt->execute([$userId]);
$notifications = $stmt->fetchAll();
$unread = unread_notification_count($userId);
$icons = ['new_request' => 'bi-inbox', 'request_update' => 'bi-arrow-repeat', 'assignment' => 'bi-person-check', 'repair_started' => 'bi-tools', 'completed' => 'bi-patch-check', 'message' => 'bi-chat-dots', 'rejected' => 'bi-x-circle', 'system' => 'bi-bell'];

$pageTitle = 'Notifications · FixFlow';
$activePage = 'notifications';
$topbarTitle = 'Notifications';
$topbarCrumb = role_label($user['role']) . ' workspace';
include __DIR__ . '/includes/app_header.php';
?>
<div class="page-head">
  <div><h1>Notifications</h1><p>Updates about your requests, jobs, messages and account. <?= $unread > 0 ? $unread . ' unread.' : 'You are all caught up.' ?></p></div>
  <div class="page-actions">
    <?php if ($unread > 0): ?><button type="button" class="btn btn-soft btn-sm" id="notifMarkAll"><i class="bi bi-check2-all"></i> Mark all as read</button><?php endif; ?>
    <a href="<?= e(url('notifications.php')) ?>" class="btn btn-outline-brand btn-sm"><i class="bi bi-arrow-clockwise"></i> Refresh</a>
  </div>
</div>

<div class="ff-card" id="notificationsPage">
  <div class="ff-card-body">
    <?php if (!$notifications): ?>
      <div class="empty-state"><div class="empty-icon"><i class="bi bi-bell-slash"></i></div><h3>No notifications yet</h3><p>When something happens on your requests or account, it will appear here. You can also watch the bell in the top bar.</p><a href="<?= e(dashboard_url($user['role'])) ?>" class="btn btn-soft btn-sm">Back to dashboard</a></div>
    <?php else: foreach ($notifications as $n): ?>
      <div class="notif-page-item<?= $n['read_at'] ? '' : ' unread' ?>">
        <span class="notif-icon"><i class="bi <?= e($icons[$n['type']] ?? 'bi-bell') ?>"></i></span>
        <div class="flex-grow-1 min-w-0">
          <strong><?= e($n['title']) ?></strong>
          <p><?= e($n['body']) ?></p>
          <div class="d-flex align-items-center gap-2 flex-wrap">
            <small><i class="bi bi-clock me-1"></i><?= e(time_ago($n['created_at'])) ?> · <?= e(format_date($n['created_at'], 'M j, Y · g:i A')) ?></small>
            <?php if ($n['link']): ?><a href="<?= e(url($n['link'])) ?>" class="btn btn-soft btn-sm py-0 px-2" style="font-size:.72rem">Open <i class="bi bi-arrow-right"></i></a><?php endif; ?>
            <?php if (!$n['read_at']): ?><button type="button" class="btn btn-outline-brand btn-sm py-0 px-2" style="font-size:.72rem" data-mark-read="<?= (int) $n['id'] ?>">Mark as read</button><?php endif; ?>
          </div>
        </div>
      </div>
    <?php endforeach; endif; ?>
  </div>
  <?php if ($totalPages > 1): ?>
    <div class="ff-pagination">
      <small>Page <?= $page ?> of <?= $totalPages ?> · <?= $total ?> notifications</small>
      <nav aria-label="Notification pages"><ul class="pagination">
        <li class="page-item<?= $page <= 1 ? ' disabled' : '' ?>"><a class="page-link" href="?<?= e(query_with(['page' => max(1, $page - 1)])) ?>" aria-label="Previous"><i class="bi bi-chevron-left"></i></a></li>
        <?php foreach (page_range($page, $totalPages) as $p): ?><li class="page-item<?= $p === $page ? ' active' : '' ?>"><a class="page-link" href="?<?= e(query_with(['page' => $p])) ?>"><?= $p ?></a></li><?php endforeach; ?>
        <li class="page-item<?= $page >= $totalPages ? ' disabled' : '' ?>"><a class="page-link" href="?<?= e(query_with(['page' => min($totalPages, $page + 1)])) ?>" aria-label="Next"><i class="bi bi-chevron-right"></i></a></li>
      </ul></nav>
    </div>
  <?php endif; ?>
</div>
<?php
$inlineScript = "document.getElementById('notificationsPage') && document.getElementById('notifMarkAll') && document.getElementById('notifMarkAll').addEventListener('click', function(){ setTimeout(function(){ if(document.getElementById('notificationsPage')) location.reload(); }, 500); });";
include __DIR__ . '/includes/app_footer.php';
?>
