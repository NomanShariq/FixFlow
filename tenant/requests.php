<?php
require_once __DIR__ . '/../config/app.php';
$user = require_role('tenant');
$userId = (int) $user['id'];

$q = get_str('q');
$status = get_str('status');
$category = (int) get_str('category', '0');
$page = current_page();
$perPage = 8;
$statuses = ['submitted', 'under_review', 'approved', 'assigned', 'in_progress', 'completed', 'rejected'];
if (!in_array($status, $statuses, true)) { $status = ''; }

$where = ['r.tenant_id = ?'];
$params = [$userId];
if ($q !== '') {
    $where[] = '(r.title LIKE ? OR r.description LIKE ? OR CAST(r.id AS CHAR) = ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $q);
}
if ($status !== '') { $where[] = 'r.status = ?'; $params[] = $status; }
if ($category > 0) { $where[] = 'r.category_id = ?'; $params[] = $category; }
$whereSql = implode(' AND ', $where);

$count = db()->prepare("SELECT COUNT(*) FROM maintenance_requests r WHERE $whereSql");
$count->execute($params);
$total = (int) $count->fetchColumn();
$totalPages = max(1, (int) ceil($total / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$stmt = db()->prepare("SELECT r.*, c.name AS category_name, c.icon AS category_icon, p.name AS property_name, pu.unit_number, ta.status AS assignment_status, tech.full_name AS technician_name FROM maintenance_requests r JOIN properties p ON p.id = r.property_id LEFT JOIN property_units pu ON pu.id = r.unit_id LEFT JOIN maintenance_categories c ON c.id = r.category_id LEFT JOIN technician_assignments ta ON ta.request_id = r.id LEFT JOIN users tech ON tech.id = ta.technician_id WHERE $whereSql ORDER BY r.created_at DESC, r.id DESC LIMIT $perPage OFFSET $offset");
$stmt->execute($params);
$requests = $stmt->fetchAll();

$hasProperty = db()->prepare("SELECT COUNT(*) FROM tenant_assignments WHERE tenant_id = ? AND status = 'active'");
$hasProperty->execute([$userId]);
$canCreate = (int) $hasProperty->fetchColumn() > 0;

$pageTitle = 'My Requests · FixFlow';
$activePage = 'requests';
$topbarTitle = 'My Requests';
$topbarCrumb = 'Tenant workspace';
include __DIR__ . '/../includes/app_header.php';
?>
<div class="page-head">
  <div><h1>My Requests</h1><p>Every maintenance issue you have reported, with its current status and technician.</p></div>
  <?php if ($canCreate): ?><div class="page-actions"><a href="<?= e(url('tenant/request-new.php')) ?>" class="btn btn-brand"><i class="bi bi-plus-lg"></i> New Request</a></div><?php endif; ?>
</div>

<div class="ff-card">
  <form method="get" action="<?= e(url('tenant/requests.php')) ?>" class="filter-bar">
    <div class="filter-field filter-search"><label for="q">Search</label><input type="search" class="form-control" id="q" name="q" value="<?= e($q) ?>" placeholder="Title, description or request number"></div>
    <div class="filter-field"><label for="status">Status</label><select class="form-select" id="status" name="status"><option value="">All statuses</option><?php foreach ($statuses as $s): ?><option value="<?= e($s) ?>" <?= $status === $s ? 'selected' : '' ?>><?= e(status_meta($s)['label']) ?></option><?php endforeach; ?></select></div>
    <div class="filter-field"><label for="category">Category</label><select class="form-select" id="category" name="category"><option value="">All categories</option><?php foreach (categories(false) as $c): ?><option value="<?= (int) $c['id'] ?>" <?= $category === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select></div>
    <div class="filter-actions"><button type="submit" class="btn btn-brand btn-sm"><i class="bi bi-funnel"></i> Filter</button><a href="<?= e(url('tenant/requests.php')) ?>" class="btn btn-soft btn-sm">Reset</a></div>
  </form>
  <?php if (!$requests): ?>
    <div class="empty-state"><div class="empty-icon"><i class="bi bi-search"></i></div><h3>No requests found</h3><p><?= ($q !== '' || $status !== '' || $category > 0) ? 'Try changing or clearing your filters.' : 'You have not submitted any maintenance requests yet.' ?></p><?php if ($q !== '' || $status !== '' || $category > 0): ?><a href="<?= e(url('tenant/requests.php')) ?>" class="btn btn-soft btn-sm">Clear filters</a><?php elseif ($canCreate): ?><a href="<?= e(url('tenant/request-new.php')) ?>" class="btn btn-brand btn-sm"><i class="bi bi-plus-lg"></i> New Request</a><?php endif; ?></div>
  <?php else: ?>
    <div class="result-count">Showing <?= (int) $offset + 1 ?>–<?= (int) $offset + count($requests) ?> of <?= $total ?> request<?= $total === 1 ? '' : 's' ?></div>
    <div class="table-wrap">
      <table class="ff-table">
        <thead><tr><th>Request</th><th>Property</th><th>Category</th><th>Priority</th><th>Status</th><th>Technician</th><th>Submitted</th><th></th></tr></thead>
        <tbody>
          <?php foreach ($requests as $r): $sm = status_meta($r['status']); $pm = priority_meta($r['priority']); ?>
            <tr>
              <td><a class="cell-title" href="<?= e(url('request.php?id=' . (int) $r['id'])) ?>"><?= e($r['title']) ?></a><span class="cell-sub">#<?= (int) $r['id'] ?></span></td>
              <td><span class="cell-title"><?= e($r['property_name']) ?></span><span class="cell-sub"><?= $r['unit_number'] ? 'Unit ' . e($r['unit_number']) : '—' ?></span></td>
              <td><span class="cell-nowrap"><i class="bi <?= e($r['category_icon'] ?: 'bi-tools') ?> text-gold me-1"></i><?= e($r['category_name'] ?: 'Uncategorised') ?></span></td>
              <td><span class="priority-pill <?= e($pm['class']) ?>"><?= e($pm['label']) ?></span></td>
              <td><span class="status-pill <?= e($sm['class']) ?>"><?= e($sm['label']) ?></span></td>
              <td><?= $r['technician_name'] ? e($r['technician_name']) : '<span class="text-muted-ff">Not assigned</span>' ?></td>
              <td class="cell-nowrap"><?= e(format_date($r['created_at'], 'M j, Y')) ?></td>
              <td class="text-end"><a href="<?= e(url('request.php?id=' . (int) $r['id'])) ?>" class="btn btn-soft btn-sm">View</a></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php if ($totalPages > 1): ?>
      <div class="ff-pagination">
        <small>Page <?= $page ?> of <?= $totalPages ?></small>
        <nav aria-label="Request pages"><ul class="pagination">
          <li class="page-item<?= $page <= 1 ? ' disabled' : '' ?>"><a class="page-link" href="?<?= e(query_with(['page' => max(1, $page - 1)])) ?>" aria-label="Previous"><i class="bi bi-chevron-left"></i></a></li>
          <?php foreach (page_range($page, $totalPages) as $p): ?><li class="page-item<?= $p === $page ? ' active' : '' ?>"><a class="page-link" href="?<?= e(query_with(['page' => $p])) ?>"><?= $p ?></a></li><?php endforeach; ?>
          <li class="page-item<?= $page >= $totalPages ? ' disabled' : '' ?>"><a class="page-link" href="?<?= e(query_with(['page' => min($totalPages, $page + 1)])) ?>" aria-label="Next"><i class="bi bi-chevron-right"></i></a></li>
        </ul></nav>
      </div>
    <?php endif; ?>
  <?php endif; ?>
</div>
<?php include __DIR__ . '/../includes/app_footer.php'; ?>
