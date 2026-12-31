<?php
require_once __DIR__ . '/../config/app.php';
$user = require_role('landlord');
$userId = (int) $user['id'];

$q = get_str('q');
$status = get_str('status');
$priority = get_str('priority');
$category = (int) get_str('category', '0');
$propertyId = (int) get_str('property', '0');
$sort = get_str('sort', 'newest');
$page = current_page();
$perPage = 10;
$statuses = ['submitted', 'under_review', 'approved', 'assigned', 'in_progress', 'completed', 'rejected'];
$priorities = ['low', 'medium', 'high', 'urgent'];
if (!in_array($status, $statuses, true)) { $status = ''; }
if (!in_array($priority, $priorities, true)) { $priority = ''; }
if (!in_array($sort, ['newest', 'oldest', 'priority'], true)) { $sort = 'newest'; }

$where = ['p.landlord_id = ?'];
$params = [$userId];
if ($q !== '') { $where[] = '(r.title LIKE ? OR r.description LIKE ? OR tu.full_name LIKE ? OR CAST(r.id AS CHAR) = ?)'; $like = '%' . $q . '%'; array_push($params, $like, $like, $like, $q); }
if ($status !== '') { $where[] = 'r.status = ?'; $params[] = $status; }
if ($priority !== '') { $where[] = 'r.priority = ?'; $params[] = $priority; }
if ($category > 0) { $where[] = 'r.category_id = ?'; $params[] = $category; }
if ($propertyId > 0) { $where[] = 'r.property_id = ?'; $params[] = $propertyId; }
$whereSql = implode(' AND ', $where);
$orderSql = $sort === 'oldest' ? 'r.created_at ASC, r.id ASC' : ($sort === 'priority' ? "FIELD(r.priority, 'urgent','high','medium','low'), r.created_at DESC" : 'r.created_at DESC, r.id DESC');

$baseFrom = 'FROM maintenance_requests r JOIN properties p ON p.id = r.property_id JOIN users tu ON tu.id = r.tenant_id LEFT JOIN maintenance_categories c ON c.id = r.category_id LEFT JOIN technician_assignments ta ON ta.request_id = r.id LEFT JOIN users tech ON tech.id = ta.technician_id LEFT JOIN property_units pu ON pu.id = r.unit_id';
$count = db()->prepare("SELECT COUNT(*) $baseFrom WHERE $whereSql");
$count->execute($params);
$total = (int) $count->fetchColumn();
$totalPages = max(1, (int) ceil($total / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;
$stmt = db()->prepare("SELECT r.*, p.name AS property_name, pu.unit_number, tu.full_name AS tenant_name, c.name AS category_name, c.icon AS category_icon, ta.status AS assignment_status, tech.full_name AS technician_name $baseFrom WHERE $whereSql ORDER BY $orderSql LIMIT $perPage OFFSET $offset");
$stmt->execute($params);
$requests = $stmt->fetchAll();

$propsStmt = db()->prepare('SELECT id, name FROM properties WHERE landlord_id = ? ORDER BY name');
$propsStmt->execute([$userId]);
$properties = $propsStmt->fetchAll();

$pageTitle = 'Maintenance Requests · FixFlow';
$activePage = 'requests';
$topbarTitle = 'Maintenance';
$pageScripts = [];
include __DIR__ . '/../includes/app_header.php';
?>
<div class="page-head">
  <div><h1>Maintenance Requests</h1><p>Review, approve, assign and track every repair across your properties.</p></div>
  <div class="page-actions">
    <a href="<?= e(url('landlord/report.php?type=requests&' . http_build_query(['q' => $q, 'status' => $status, 'priority' => $priority, 'category' => $category ?: '', 'property' => $propertyId ?: '']))) ?>" class="btn btn-soft"><i class="bi bi-download"></i> Export CSV</a>
    <a href="<?= e(url('landlord/properties.php')) ?>" class="btn btn-outline-brand"><i class="bi bi-buildings"></i> Properties</a>
  </div>
</div>

<div class="ff-card">
  <form method="get" action="<?= e(url('landlord/requests.php')) ?>" class="filter-bar">
    <div class="filter-field filter-search"><label for="q">Search</label><input type="search" class="form-control" id="q" name="q" value="<?= e($q) ?>" placeholder="Request, tenant or number"></div>
    <div class="filter-field"><label for="property">Property</label><select class="form-select" id="property" name="property"><option value="">All properties</option><?php foreach ($properties as $p): ?><option value="<?= (int) $p['id'] ?>" <?= $propertyId === (int) $p['id'] ? 'selected' : '' ?>><?= e($p['name']) ?></option><?php endforeach; ?></select></div>
    <div class="filter-field"><label for="status">Status</label><select class="form-select" id="status" name="status"><option value="">All statuses</option><?php foreach ($statuses as $s): ?><option value="<?= e($s) ?>" <?= $status === $s ? 'selected' : '' ?>><?= e(status_meta($s)['label']) ?></option><?php endforeach; ?></select></div>
    <div class="filter-field"><label for="priority">Priority</label><select class="form-select" id="priority" name="priority"><option value="">All priorities</option><?php foreach ($priorities as $pr): ?><option value="<?= e($pr) ?>" <?= $priority === $pr ? 'selected' : '' ?>><?= e(ucfirst($pr)) ?></option><?php endforeach; ?></select></div>
    <div class="filter-field"><label for="category">Category</label><select class="form-select" id="category" name="category"><option value="">All categories</option><?php foreach (categories(false) as $c): ?><option value="<?= (int) $c['id'] ?>" <?= $category === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select></div>
    <div class="filter-field"><label for="sort">Sort</label><select class="form-select" id="sort" name="sort"><option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest first</option><option value="oldest" <?= $sort === 'oldest' ? 'selected' : '' ?>>Oldest first</option><option value="priority" <?= $sort === 'priority' ? 'selected' : '' ?>>Priority</option></select></div>
    <div class="filter-actions"><button type="submit" class="btn btn-brand btn-sm"><i class="bi bi-funnel"></i> Apply</button><a href="<?= e(url('landlord/requests.php')) ?>" class="btn btn-soft btn-sm">Reset</a></div>
  </form>
  <?php if (!$requests): ?>
    <div class="empty-state"><div class="empty-icon"><i class="bi bi-clipboard2-x"></i></div><h3>No requests match your filters</h3><p>Try a different search, or reset the filters to see all maintenance requests.</p><a href="<?= e(url('landlord/requests.php')) ?>" class="btn btn-soft btn-sm">Reset filters</a></div>
  <?php else: ?>
    <div class="result-count">Showing <?= (int) $offset + 1 ?>–<?= (int) $offset + count($requests) ?> of <?= $total ?> request<?= $total === 1 ? '' : 's' ?></div>
    <div class="table-wrap">
      <table class="ff-table">
        <thead><tr><th>Request</th><th>Property / unit</th><th>Tenant</th><th>Category</th><th>Priority</th><th>Status</th><th>Technician</th><th>Submitted</th><th></th></tr></thead>
        <tbody>
          <?php foreach ($requests as $r): $sm = status_meta($r['status']); $pm = priority_meta($r['priority']); ?>
            <tr>
              <td><a class="cell-title" href="<?= e(url('request.php?id=' . (int) $r['id'])) ?>"><?= e($r['title']) ?></a><span class="cell-sub">#<?= (int) $r['id'] ?> · <?= e(time_ago($r['created_at'])) ?></span></td>
              <td><span class="cell-title" style="font-weight:600"><?= e($r['property_name']) ?></span><span class="cell-sub"><?= $r['unit_number'] ? 'Unit ' . e($r['unit_number']) : '—' ?></span></td>
              <td><?= e($r['tenant_name']) ?></td>
              <td><span class="cell-nowrap"><i class="bi <?= e($r['category_icon'] ?: 'bi-tools') ?> text-gold me-1"></i><?= e($r['category_name'] ?: 'Uncategorised') ?></span></td>
              <td><span class="priority-pill <?= e($pm['class']) ?>"><?= e($pm['label']) ?></span></td>
              <td><span class="status-pill <?= e($sm['class']) ?>"><?= e($sm['label']) ?></span></td>
              <td><?= $r['technician_name'] ? e($r['technician_name']) : '<span class="text-muted-ff">Not assigned</span>' ?></td>
              <td class="cell-nowrap"><?= e(format_date($r['created_at'], 'M j, Y')) ?></td>
              <td class="text-end"><a href="<?= e(url('request.php?id=' . (int) $r['id'])) ?>" class="btn btn-soft btn-sm"><?= in_array($r['status'], ['submitted', 'under_review'], true) ? 'Review' : 'View' ?></a></td>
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
