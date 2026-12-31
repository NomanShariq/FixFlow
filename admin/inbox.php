<?php
require_once __DIR__ . '/../config/app.php';
$user = require_role('admin');
$userId = (int) $user['id'];

if (is_post()) {
    require_csrf();
    $action = post_str('action');
    try {
        $id = (int) post_str('id', '0');
        $stmt = db()->prepare('SELECT * FROM contact_messages WHERE id = ?');
        $stmt->execute([$id]);
        $msg = $stmt->fetch();
        if (!$msg) { throw new RuntimeException('Contact message not found.'); }
        if ($action === 'mark_read') {
            db()->prepare("UPDATE contact_messages SET status = 'read' WHERE id = ?")->execute([$id]);
            flash('success', 'Message marked as read.');
        } elseif ($action === 'mark_unread') {
            db()->prepare("UPDATE contact_messages SET status = 'new' WHERE id = ?")->execute([$id]);
            flash('success', 'Message marked as new.');
        } elseif ($action === 'delete') {
            db()->prepare('DELETE FROM contact_messages WHERE id = ?')->execute([$id]);
            log_activity($userId, 'contact.deleted', 'contact_message', null, $user['full_name'] . ' deleted the contact message "' . mb_substr($msg['subject'], 0, 80) . '" from ' . $msg['name'] . '.');
            flash('success', 'Contact message deleted.');
        } else {
            throw new RuntimeException('Unknown inbox action.');
        }
    } catch (RuntimeException $e) {
        flash('error', $e->getMessage());
    } catch (Throwable $e) {
        error_log('Admin inbox action failed: ' . $e->getMessage());
        flash('error', 'The action could not be completed. Please try again.');
    }
    redirect('admin/inbox.php?' . http_build_query(array_filter(['status' => $status ?? get_str('status'), 'page' => current_page() > 1 ? current_page() : null])));
}

$q = get_str('q');
$statusFilter = get_str('status');
if (!in_array($statusFilter, ['new', 'read'], true)) { $statusFilter = ''; }
$page = current_page();
$perPage = 8;
$where = ['1 = 1'];
$params = [];
if ($q !== '') { $where[] = '(name LIKE ? OR email LIKE ? OR subject LIKE ? OR message LIKE ?)'; $like = '%' . $q . '%'; array_push($params, $like, $like, $like, $like); }
if ($statusFilter !== '') { $where[] = 'status = ?'; $params[] = $statusFilter; }
$whereSql = implode(' AND ', $where);
$count = db()->prepare("SELECT COUNT(*) FROM contact_messages WHERE $whereSql");
$count->execute($params);
$total = (int) $count->fetchColumn();
$totalPages = max(1, (int) ceil($total / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;
$stmt = db()->prepare("SELECT * FROM contact_messages WHERE $whereSql ORDER BY created_at DESC, id DESC LIMIT $perPage OFFSET $offset");
$stmt->execute($params);
$messages = $stmt->fetchAll();
$stats = db()->query("SELECT COUNT(*) AS total, COALESCE(SUM(status = 'new'),0) AS new_count, COALESCE(SUM(status = 'read'),0) AS read_count FROM contact_messages")->fetch();

$returnQuery = http_build_query(array_filter(['q' => $q, 'status' => $statusFilter]));

$pageTitle = 'Contact Inbox · FixFlow';
$activePage = 'inbox';
$topbarTitle = 'Contact Inbox';
include __DIR__ . '/../includes/app_header.php';
?>
<div class="page-head">
  <div><h1>Contact Inbox</h1><p>Messages sent through the public contact form. Reply by email, mark messages as read and remove spam.</p></div>
  <div class="page-actions">
    <a href="<?= e(url('contact.php')) ?>" class="btn btn-soft" target="_blank" rel="noopener"><i class="bi bi-box-arrow-up-right"></i> Open contact form</a>
  </div>
</div>

<div class="stat-grid">
  <div class="stat-card"><a class="stat-link" href="<?= e(url('admin/inbox.php')) ?>" aria-label="All messages"></a><div class="stat-card-top"><span class="stat-label">Total messages</span><span class="stat-icon navy"><i class="bi bi-envelope"></i></span></div><div class="stat-value"><?= (int) $stats['total'] ?></div><div class="stat-meta">From the public contact form</div></div>
  <div class="stat-card"><a class="stat-link" href="<?= e(url('admin/inbox.php?status=new')) ?>" aria-label="New messages"></a><div class="stat-card-top"><span class="stat-label">New / unread</span><span class="stat-icon terra"><i class="bi bi-envelope-exclamation"></i></span></div><div class="stat-value"><?= (int) $stats['new_count'] ?></div><div class="stat-meta <?= (int) $stats['new_count'] > 0 ? 'warn' : '' ?>"><i class="bi bi-clock"></i> Waiting for a reply</div></div>
  <div class="stat-card"><a class="stat-link" href="<?= e(url('admin/inbox.php?status=read')) ?>" aria-label="Read messages"></a><div class="stat-card-top"><span class="stat-label">Read</span><span class="stat-icon"><i class="bi bi-envelope-open"></i></span></div><div class="stat-value"><?= (int) $stats['read_count'] ?></div><div class="stat-meta up"><i class="bi bi-check2-circle"></i> Already reviewed</div></div>
  <div class="stat-card"><a class="stat-link" href="<?= e(url('admin/activity.php')) ?>" aria-label="View activity log"></a><div class="stat-card-top"><span class="stat-label">Support email</span><span class="stat-icon gold"><i class="bi bi-life-preserver"></i></span></div><div class="stat-value" style="font-size:1.05rem;letter-spacing:-.01em;word-break:break-all"><?= e(setting('support_email', 'support@fixflow.demo')) ?></div><div class="stat-meta">Shown on the public website</div></div>
</div>

<div class="ff-card">
  <form method="get" action="<?= e(url('admin/inbox.php')) ?>" class="filter-bar">
    <div class="filter-field filter-search"><label for="q">Search</label><input type="search" class="form-control" id="q" name="q" value="<?= e($q) ?>" placeholder="Name, email, subject or message"></div>
    <div class="filter-field"><label for="status">Status</label><select class="form-select" id="status" name="status"><option value="">All messages</option><option value="new" <?= $statusFilter === 'new' ? 'selected' : '' ?>>New / unread</option><option value="read" <?= $statusFilter === 'read' ? 'selected' : '' ?>>Read</option></select></div>
    <div class="filter-actions"><button type="submit" class="btn btn-brand btn-sm"><i class="bi bi-funnel"></i> Apply</button><a href="<?= e(url('admin/inbox.php')) ?>" class="btn btn-soft btn-sm">Reset</a></div>
  </form>
  <?php if (!$messages): ?>
    <div class="empty-state"><div class="empty-icon"><i class="bi bi-inbox"></i></div><h3>No contact messages match your filters</h3><p><?= $q !== '' || $statusFilter !== '' ? 'Try a different search or reset the filters.' : 'Messages sent from the public contact form will arrive here.' ?></p><a href="<?= e(url('admin/inbox.php')) ?>" class="btn btn-soft btn-sm">Reset filters</a></div>
  <?php else: ?>
    <div class="result-count">Showing <?= (int) $offset + 1 ?>–<?= (int) $offset + count($messages) ?> of <?= $total ?> message<?= $total === 1 ? '' : 's' ?></div>
    <div class="ff-card-body pt-3">
      <div class="d-grid gap-3">
        <?php foreach ($messages as $m): $isNew = $m['status'] === 'new'; ?>
          <div class="p-3 rounded-4 border" style="border-color:<?= $isNew ? '#ead9b9' : 'var(--border)' ?> !important;background:<?= $isNew ? '#fdfaf4' : '#fff' ?>">
            <div class="d-flex align-items-start justify-content-between gap-3 flex-wrap">
              <div class="d-flex gap-3 align-items-start">
                <span class="user-avatar" style="width:42px;height:42px;border-radius:12px;font-size:.8rem;<?= $isNew ? 'background:#f4ebd9;color:#876833' : '' ?>"><?= e(initials($m['name'])) ?></span>
                <div>
                  <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                    <strong style="font-size:.92rem;color:var(--navy)"><?= e($m['name']) ?></strong>
                    <span class="status-pill <?= $isNew ? 'under-review' : 'completed' ?>"><?= $isNew ? 'New' : 'Read' ?></span>
                    <?php if ($isNew): ?><span class="demo-tag"><i class="bi bi-dot"></i>Needs attention</span><?php endif; ?>
                  </div>
                  <div class="text-muted-ff" style="font-size:.78rem"><i class="bi bi-envelope me-1"></i><a href="mailto:<?= e($m['email']) ?>" style="color:inherit;text-decoration:underline"><?= e($m['email']) ?></a><span class="mx-2">·</span><i class="bi bi-clock me-1"></i><?= e(format_date($m['created_at'], 'M j, Y · g:i A')) ?><span class="mx-2">·</span>#<?= (int) $m['id'] ?></div>
                </div>
              </div>
              <div class="d-flex gap-2 flex-wrap">
                <a href="mailto:<?= e($m['email']) ?>?subject=<?= e(rawurlencode('Re: ' . $m['subject'])) ?>" class="btn btn-brand btn-sm"><i class="bi bi-reply"></i> Reply by email</a>
                <form method="post" action="<?= e(url('admin/inbox.php?' . $returnQuery)) ?>" class="d-inline">
                  <?= csrf_field() ?><input type="hidden" name="action" value="<?= $isNew ? 'mark_read' : 'mark_unread' ?>"><input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
                  <button type="submit" class="btn btn-soft btn-sm"><i class="bi <?= $isNew ? 'bi-envelope-open' : 'bi-envelope' ?>"></i> Mark as <?= $isNew ? 'read' : 'new' ?></button>
                </form>
                <form method="post" action="<?= e(url('admin/inbox.php?' . $returnQuery)) ?>" class="d-inline">
                  <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
                  <button type="submit" class="btn btn-danger-soft btn-sm" data-confirm="Delete the message from <?= e($m['name']) ?>? This cannot be undone." data-confirm-title="Delete message" data-confirm-label="Delete"><i class="bi bi-trash3"></i></button>
                </form>
              </div>
            </div>
            <div class="mt-3 pt-3 border-top" style="border-color:#f0ece4 !important">
              <strong class="d-block mb-1" style="font-size:.86rem;color:var(--navy)"><i class="bi bi-chat-left-text text-gold me-2"></i><?= e($m['subject']) ?></strong>
              <p class="mb-0" style="font-size:.86rem;line-height:1.7;color:#4c5a54;white-space:pre-line"><?= e($m['message']) ?></p>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
    <?php if ($totalPages > 1): ?>
      <div class="ff-pagination">
        <small>Page <?= $page ?> of <?= $totalPages ?></small>
        <nav aria-label="Inbox pages"><ul class="pagination">
          <li class="page-item<?= $page <= 1 ? ' disabled' : '' ?>"><a class="page-link" href="?<?= e(query_with(['page' => max(1, $page - 1)])) ?>" aria-label="Previous"><i class="bi bi-chevron-left"></i></a></li>
          <?php foreach (page_range($page, $totalPages) as $p): ?><li class="page-item<?= $p === $page ? ' active' : '' ?>"><a class="page-link" href="?<?= e(query_with(['page' => $p])) ?>"><?= $p ?></a></li><?php endforeach; ?>
          <li class="page-item<?= $page >= $totalPages ? ' disabled' : '' ?>"><a class="page-link" href="?<?= e(query_with(['page' => min($totalPages, $page + 1)])) ?>" aria-label="Next"><i class="bi bi-chevron-right"></i></a></li>
        </ul></nav>
      </div>
    <?php endif; ?>
  <?php endif; ?>
</div>
<?php include __DIR__ . '/../includes/app_footer.php'; ?>
