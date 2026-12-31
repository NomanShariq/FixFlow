<?php
require_once __DIR__ . '/../config/app.php';
$user = require_role('admin');

$q = get_str('q');
$actionFilter = get_str('action');
$userFilter = (int) get_str('user', '0');
$page = current_page();
$perPage = 15;

$actions = db()->query('SELECT DISTINCT action FROM activity_logs ORDER BY action')->fetchAll(PDO::FETCH_COLUMN);
if ($actionFilter !== '' && !in_array($actionFilter, $actions, true)) { $actionFilter = ''; }

$where = ['1 = 1'];
$params = [];
if ($q !== '') { $where[] = '(al.description LIKE ? OR al.action LIKE ? OR u.full_name LIKE ? OR al.ip_address LIKE ?)'; $like = '%' . $q . '%'; array_push($params, $like, $like, $like, $like); }
if ($actionFilter !== '') { $where[] = 'al.action = ?'; $params[] = $actionFilter; }
if ($userFilter > 0) { $where[] = 'al.user_id = ?'; $params[] = $userFilter; }
$whereSql = implode(' AND ', $where);
$baseFrom = 'FROM activity_logs al LEFT JOIN users u ON u.id = al.user_id';
$count = db()->prepare("SELECT COUNT(*) $baseFrom WHERE $whereSql");
$count->execute($params);
$total = (int) $count->fetchColumn();
$totalPages = max(1, (int) ceil($total / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;
$stmt = db()->prepare("SELECT al.*, u.full_name AS user_name, u.role AS user_role, u.email AS user_email $baseFrom WHERE $whereSql ORDER BY al.created_at DESC, al.id DESC LIMIT $perPage OFFSET $offset");
$stmt->execute($params);
$logs = $stmt->fetchAll();

$users = db()->query('SELECT id, full_name FROM users ORDER BY full_name')->fetchAll();
$stats = db()->query("SELECT COUNT(*) AS total, COALESCE(SUM(created_at >= CURDATE()),0) AS today, COALESCE(SUM(created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)),0) AS week, COALESCE(SUM(action LIKE 'auth.%'),0) AS signins FROM activity_logs")->fetch();

$iconFor = static function (string $action): string {
    return match (true) {
        str_starts_with($action, 'auth.') => 'bi-box-arrow-in-right',
        str_starts_with($action, 'request.') => 'bi-clipboard2-pulse',
        str_starts_with($action, 'job.') => 'bi-tools',
        str_starts_with($action, 'technician.') => 'bi-person-check',
        str_starts_with($action, 'property'), str_starts_with($action, 'unit'), str_starts_with($action, 'tenant.') => 'bi-buildings',
        str_starts_with($action, 'expense.') => 'bi-receipt',
        str_starts_with($action, 'category.') => 'bi-tags',
        str_starts_with($action, 'user.') => 'bi-people',
        str_starts_with($action, 'contact.') => 'bi-envelope',
        str_starts_with($action, 'settings.') => 'bi-sliders',
        default => 'bi-activity',
    };
};

$pageTitle = 'Activity Log · FixFlow';
$activePage = 'activity';
$topbarTitle = 'Activity Log';
include __DIR__ . '/../includes/app_header.php';
?>
<div class="page-head">
  <div><h1>Activity Log</h1><p>An audit trail of sign-ins, approvals, assignments, payments records and administrative changes made on FixFlow.</p></div>
  <div class="page-actions">
    <a href="<?= e(url('admin/dashboard.php')) ?>" class="btn btn-soft"><i class="bi bi-grid-1x2"></i> Overview</a>
  </div>
</div>

<div class="stat-grid">
  <div class="stat-card"><div class="stat-card-top"><span class="stat-label">Total events</span><span class="stat-icon navy"><i class="bi bi-activity"></i></span></div><div class="stat-value"><?= (int) $stats['total'] ?></div><div class="stat-meta">Recorded audit entries</div></div>
  <div class="stat-card"><div class="stat-card-top"><span class="stat-label">Today</span><span class="stat-icon"><i class="bi bi-calendar-check"></i></span></div><div class="stat-value"><?= (int) $stats['today'] ?></div><div class="stat-meta up">Since midnight</div></div>
  <div class="stat-card"><div class="stat-card-top"><span class="stat-label">Last 7 days</span><span class="stat-icon gold"><i class="bi bi-calendar-week"></i></span></div><div class="stat-value"><?= (int) $stats['week'] ?></div><div class="stat-meta">Recent platform activity</div></div>
  <div class="stat-card"><div class="stat-card-top"><span class="stat-label">Sign-in events</span><span class="stat-icon blue"><i class="bi bi-box-arrow-in-right"></i></span></div><div class="stat-value"><?= (int) $stats['signins'] ?></div><div class="stat-meta">Successful sign-ins and sign-outs</div></div>
</div>

<div class="ff-card">
  <form method="get" action="<?= e(url('admin/activity.php')) ?>" class="filter-bar">
    <div class="filter-field filter-search"><label for="q">Search</label><input type="search" class="form-control" id="q" name="q" value="<?= e($q) ?>" placeholder="Description, action, user or IP"></div>
    <div class="filter-field"><label for="action">Event type</label><select class="form-select" id="action" name="action"><option value="">All event types</option><?php foreach ($actions as $a): ?><option value="<?= e($a) ?>" <?= $actionFilter === $a ? 'selected' : '' ?>><?= e($a) ?></option><?php endforeach; ?></select></div>
    <div class="filter-field"><label for="user">User</label><select class="form-select" id="user" name="user"><option value="">All users</option><?php foreach ($users as $u): ?><option value="<?= (int) $u['id'] ?>" <?= $userFilter === (int) $u['id'] ? 'selected' : '' ?>><?= e($u['full_name']) ?></option><?php endforeach; ?></select></div>
    <div class="filter-actions"><button type="submit" class="btn btn-brand btn-sm"><i class="bi bi-funnel"></i> Apply</button><a href="<?= e(url('admin/activity.php')) ?>" class="btn btn-soft btn-sm">Reset</a></div>
  </form>
  <?php if (!$logs): ?>
    <div class="empty-state"><div class="empty-icon"><i class="bi bi-activity"></i></div><h3>No activity matches your filters</h3><p>Try a different search or reset the filters to see the complete audit trail.</p><a href="<?= e(url('admin/activity.php')) ?>" class="btn btn-soft btn-sm">Reset filters</a></div>
  <?php else: ?>
    <div class="result-count">Showing <?= (int) $offset + 1 ?>–<?= (int) $offset + count($logs) ?> of <?= $total ?> event<?= $total === 1 ? '' : 's' ?></div>
    <div class="table-wrap">
      <table class="ff-table">
        <thead><tr><th>Event</th><th>Actor</th><th>Description</th><th>Entity</th><th>IP address</th><th>When</th></tr></thead>
        <tbody>
          <?php foreach ($logs as $l): ?>
            <tr>
              <td><span class="d-inline-flex align-items-center gap-2"><span class="timeline-dot" style="width:29px;height:29px;font-size:.72rem"><i class="bi <?= e($iconFor($l['action'])) ?>"></i></span><span class="role-pill"><?= e($l['action']) ?></span></span></td>
              <td><?php if ($l['user_name']): ?><span class="table-person"><span class="user-avatar"><?= e(initials($l['user_name'])) ?></span><span><span class="cell-title" style="font-weight:600"><?= e($l['user_name']) ?></span><span class="cell-sub"><?= e(role_label($l['user_role'] ?? '')) ?></span></span></span><?php else: ?><span class="text-muted-ff">System</span><?php endif; ?></td>
              <td style="min-width:260px"><?= e($l['description']) ?></td>
              <td><?= $l['entity_type'] ? '<span class="role-pill">' . e($l['entity_type']) . ($l['entity_id'] ? ' #' . (int) $l['entity_id'] : '') . '</span>' : '<span class="text-muted-ff">—</span>' ?></td>
              <td class="cell-nowrap"><small class="text-muted-ff"><?= e($l['ip_address'] ?: '—') ?></small></td>
              <td class="cell-nowrap"><span class="cell-title" style="font-weight:600"><?= e(format_date($l['created_at'], 'M j, Y')) ?></span><span class="cell-sub"><?= e(format_date($l['created_at'], 'g:i A')) ?> · <?= e(time_ago($l['created_at'])) ?></span></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php if ($totalPages > 1): ?>
      <div class="ff-pagination">
        <small>Page <?= $page ?> of <?= $totalPages ?></small>
        <nav aria-label="Activity pages"><ul class="pagination">
          <li class="page-item<?= $page <= 1 ? ' disabled' : '' ?>"><a class="page-link" href="?<?= e(query_with(['page' => max(1, $page - 1)])) ?>" aria-label="Previous"><i class="bi bi-chevron-left"></i></a></li>
          <?php foreach (page_range($page, $totalPages) as $p): ?><li class="page-item<?= $p === $page ? ' active' : '' ?>"><a class="page-link" href="?<?= e(query_with(['page' => $p])) ?>"><?= $p ?></a></li><?php endforeach; ?>
          <li class="page-item<?= $page >= $totalPages ? ' disabled' : '' ?>"><a class="page-link" href="?<?= e(query_with(['page' => min($totalPages, $page + 1)])) ?>" aria-label="Next"><i class="bi bi-chevron-right"></i></a></li>
        </ul></nav>
      </div>
    <?php endif; ?>
  <?php endif; ?>
</div>
<?php include __DIR__ . '/../includes/app_footer.php'; ?>
