<?php
require_once __DIR__ . '/../config/app.php';
$user = require_role('admin');

$q = get_str('q');
$status = get_str('status');
$priority = get_str('priority');
$category = (int) get_str('category', '0');
$propertyId = (int) get_str('property', '0');
$sort = get_str('sort', 'newest');
$statuses = ['submitted', 'under_review', 'approved', 'assigned', 'in_progress', 'completed', 'rejected'];
$priorities = ['low', 'medium', 'high', 'urgent'];
if (!in_array($status, $statuses, true)) { $status = ''; }
if (!in_array($priority, $priorities, true)) { $priority = ''; }
if (!in_array($sort, ['newest', 'oldest', 'priority'], true)) { $sort = 'newest'; }
$page = current_page();
$perPage = 12;

$where = ['1 = 1'];
$params = [];
if ($q !== '') { $where[] = '(r.title LIKE ? OR r.description LIKE ? OR tu.full_name LIKE ? OR p.name LIKE ? OR CAST(r.id AS CHAR) = ?)'; $like = '%' . $q . '%'; array_push($params, $like, $like, $like, $like, $q); }
if ($status !== '') { $where[] = 'r.status = ?'; $params[] = $status; }
if ($priority !== '') { $where[] = 'r.priority = ?'; $params[] = $priority; }
if ($category > 0) { $where[] = 'r.category_id = ?'; $params[] = $category; }
if ($propertyId > 0) { $where[] = 'r.property_id = ?'; $params[] = $propertyId; }
$whereSql = implode(' AND ', $where);
$orderSql = $sort === 'oldest' ? 'r.created_at ASC, r.id ASC' : ($sort === 'priority' ? "FIELD(r.priority, 'urgent','high','medium','low'), r.created_at DESC" : 'r.created_at DESC, r.id DESC');

$baseFrom = 'FROM maintenance_requests r JOIN properties p ON p.id = r.property_id JOIN users tu ON tu.id = r.tenant_id JOIN users lu ON lu.id = p.landlord_id LEFT JOIN maintenance_categories c ON c.id = r.category_id LEFT JOIN technician_assignments ta ON ta.request_id = r.id LEFT JOIN users tech ON tech.id = ta.technician_id LEFT JOIN property_units pu ON pu.id = r.unit_id';
$count = db()->prepare("SELECT COUNT(*) $baseFrom WHERE $whereSql");
$count->execute($params);
$total = (int) $count->fetchColumn();
$totalPages = max(1, (int) ceil($total / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;
$stmt = db()->prepare("SELECT r.*, p.name AS property_name, pu.unit_number, tu.full_name AS tenant_name, lu.full_name AS landlord_name, c.name AS category_name, c.icon AS category_icon, ta.status AS assignment_status, tech.full_name AS technician_name $baseFrom WHERE $whereSql ORDER BY $orderSql LIMIT $perPage OFFSET $offset");
$stmt->execute($params);
$requests = $stmt->fetchAll();

$properties = db()->query('SELECT id, name FROM properties ORDER BY name')->fetchAll();
$stats = db()->query("SELECT COUNT(*) AS total, COALESCE(SUM(status = 'completed'),0) AS completed, COALESCE(SUM(status = 'rejected'),0) AS rejected, COALESCE(SUM(status NOT IN ('completed','rejected')),0) AS active, COALESCE(SUM(status NOT IN ('completed','rejected') AND priority IN ('urgent','high')),0) AS high_open FROM maintenance_requests")->fetch();
$selectedProperty = null;
if ($propertyId > 0) { foreach ($properties as $p) { if ((int) $p['id'] === $propertyId) { $selectedProperty = $p; break; } } }

$pageTitle = 'All Requests · FixFlow';
$activePage = 'requests';
$topbarTitle = 'All Requests';
include __DIR__ . '/../includes/app_header.php';
?>
<div class="page-head">
  <div><h1>All Maintenance Requests</h1><p>Read-only view of every request on the platform. Open a request to see its full timeline, photos, messages and people.</p></div>
  <div class="page-actions">
    <a href="<?= e(url('admin/analytics.php')) ?>" class="btn btn-soft"><i class="bi bi-bar-chart-line"></i> Analytics</a>
  </div>
</div>

<?php if ($selectedProperty): ?><div class="ff-alert info"><i class="bi bi-funnel-fill"></i><div>Showing requests for <strong><?= e($selectedProperty['name']) ?></strong>. <a href="<?= e(url('admin/requests.php')) ?>" class="fw-bold">Show all requests</a></div></div><?php endif; ?>

<div class="stat-grid stat-grid-5">
  <div class="stat-card"><a class="stat-link" href="<?= e(url('admin/requests.php')) ?>" aria-label="All requests"></a><div class="stat-card-top"><span class="stat-label">Total requests</span><span class="stat-icon navy"><i class="bi bi-clipboard2-pulse"></i></span></div><div class="stat-value"><?= (int) $stats['total'] ?></div><div class="stat-meta">All time</div></div>
  <div class="stat-card"><a class="stat-link" href="<?= e(url('admin/requests.php')) ?>" aria-label="Active requests"></a><div class="stat-card-top"><span class="stat-label">Active</span><span class="stat-icon gold"><i class="bi bi-activity"></i></span></div><div class="stat-value"><?= (int) $stats['active'] ?></div><div class="stat-meta warn">In the workflow now</div></div>
  <div class="stat-card"><a class="stat-link" href="<?= e(url('admin/requests.php')) ?>" aria-label="High priority open requests"></a><div class="stat-card-top"><span class="stat-label">Open high / urgent</span><span class="stat-icon terra"><i class="bi bi-exclamation-triangle"></i></span></div><div class="stat-value"><?= (int) $stats['high_open'] ?></div><div class="stat-meta">Need fast attention</div></div>
  <div class="stat-card"><a class="stat-link" href="<?= e(url('admin/requests.php?status=completed')) ?>" aria-label="Completed requests"></a><div class="stat-card-top"><span class="stat-label">Completed</span><span class="stat-icon"><i class="bi bi-patch-check"></i></span></div><div class="stat-value"><?= (int) $stats['completed'] ?></div><div class="stat-meta up">Resolved with evidence</div></div>
  <div class="stat-card"><a class="stat-link" href="<?= e(url('admin/requests.php?status=rejected')) ?>" aria-label="Rejected requests"></a><div class="stat-card-top"><span class="stat-label">Rejected</span><span class="stat-icon blue"><i class="bi bi-x-circle"></i></span></div><div class="stat-value"><?= (int) $stats['rejected'] ?></div><div class="stat-meta">Not approved</div></div>
</div>

<div class="ff-card">
  <form method="get" action="<?= e(url('admin/requests.php')) ?>" class="filter-bar">
    <div class="filter-field filter-search"><label for="q">Search</label><input type="search" class="form-control" id="q" name="q" value="<?= e($q) ?>" placeholder="Request, tenant, property or number"></div>
    <div class="filter-field"><label for="property">Property</label><select class="form-select" id="property" name="property"><option value="">All properties</option><?php foreach ($properties as $p): ?><option value="<?= (int) $p['id'] ?>" <?= $propertyId === (int) $p['id'] ? 'selected' : '' ?>><?= e($p['name']) ?></option><?php endforeach; ?></select></div>
    <div class="filter-field"><label for="status">Status</label><select class="form-select" id="status" name="status"><option value="">All statuses</option><?php foreach ($statuses as $s): ?><option value="<?= e($s) ?>" <?= $status === $s ? 'selected' : '' ?>><?= e(status_meta($s)['label']) ?></option><?php endforeach; ?></select></div>
    <div class="filter-field"><label for="priority">Priority</label><select class="form-select" id="priority" name="priority"><option value="">All priorities</option><?php foreach ($priorities as $pr): ?><option value="<?= e($pr) ?>" <?= $priority === $pr ? 'selected' : '' ?>><?= e(ucfirst($pr)) ?></option><?php endforeach; ?></select></div>
    <div class="filter-field"><label for="category">Category</label><select class="form-select" id="category" name="category"><option value="">All categories</option><?php foreach (categories(false) as $c): ?><option value="<?= (int) $c['id'] ?>" <?= $category === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select></div>
    <div class="filter-field"><label for="sort">Sort</label><select class="form-select" id="sort" name="sort"><option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest first</option><option value="oldest" <?= $sort === 'oldest' ? 'selected' : '' ?>>Oldest first</option><option value="priority" <?= $sort === 'priority' ? 'selected' : '' ?>>Priority</option></select></div>
    <div class="filter-actions"><button type="submit" class="btn btn-brand btn-sm"><i class="bi bi-funnel"></i> Apply</button><a href="<?= e(url('admin/requests.php')) ?>" class="btn btn-soft btn-sm">Reset</a></div>
  </form>
  <?php if (!$requests): ?>
    <div class="empty-state"><div class="empty-icon"><i class="bi bi-clipboard2-x"></i></div><h3>No requests match your filters</h3><p>Try a different search, or reset the filters to see every maintenance request.</p><a href="<?= e(url('admin/requests.php')) ?>" class="btn btn-soft btn-sm">Reset filters</a></div>
  <?php else: ?>
    <div class="result-count">Showing <?= (int) $offset + 1 ?>–<?= (int) $offset + count($requests) ?> of <?= $total ?> request<?= $total === 1 ? '' : 's' ?></div>
    <div class="table-wrap">
      <table class="ff-table">
        <thead><tr><th>Request</th><th>Property / unit</th><th>Tenant</th><th>Landlord</th><th>Category</th><th>Priority</th><th>Status</th><th>Technician</th><th>Submitted</th><th></th></tr></thead>
        <tbody>
          <?php foreach ($requests as $r): $sm = status_meta($r['status']); $pm = priority_meta($r['priority']); ?>
            <tr>
              <td><a class="cell-title" href="<?= e(url('request.php?id=' . (int) $r['id'])) ?>"><?= e($r['title']) ?></a><span class="cell-sub">#<?= (int) $r['id'] ?> · <?= e(time_ago($r['created_at'])) ?></span></td>
              <td><span class="cell-title" style="font-weight:600"><?= e($r['property_name']) ?></span><span class="cell-sub"><?= $r['unit_number'] ? 'Unit ' . e($r['unit_number']) : '—' ?></span></td>
              <td><?= e($r['tenant_name']) ?></td>
              <td><?= e($r['landlord_name']) ?></td>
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
