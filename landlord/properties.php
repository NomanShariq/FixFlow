<?php
require_once __DIR__ . '/../config/app.php';
$user = require_role('landlord');
$userId = (int) $user['id'];

$q = get_str('q');
$status = get_str('status');
$statuses = ['active', 'inactive', 'under_maintenance'];
if (!in_array($status, $statuses, true)) { $status = ''; }
$page = current_page();
$perPage = 9;

$where = ['p.landlord_id = ?'];
$params = [$userId];
if ($q !== '') { $where[] = '(p.name LIKE ? OR p.address LIKE ? OR p.city LIKE ?)'; $like = '%' . $q . '%'; array_push($params, $like, $like, $like); }
if ($status !== '') { $where[] = 'p.status = ?'; $params[] = $status; }
$whereSql = implode(' AND ', $where);

$count = db()->prepare("SELECT COUNT(*) FROM properties p WHERE $whereSql");
$count->execute($params);
$total = (int) $count->fetchColumn();
$totalPages = max(1, (int) ceil($total / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;
$stmt = db()->prepare("SELECT p.*, (SELECT COUNT(*) FROM property_units pu WHERE pu.property_id = p.id) AS unit_count, (SELECT COUNT(*) FROM property_units pu WHERE pu.property_id = p.id AND pu.status = 'occupied') AS occupied_count, (SELECT COUNT(*) FROM maintenance_requests r WHERE r.property_id = p.id AND r.status NOT IN ('completed','rejected')) AS open_count, (SELECT COUNT(*) FROM maintenance_requests r WHERE r.property_id = p.id) AS request_count FROM properties p WHERE $whereSql ORDER BY p.created_at DESC, p.id DESC LIMIT $perPage OFFSET $offset");
$stmt->execute($params);
$properties = $stmt->fetchAll();
$statusLabels = ['active' => 'Active', 'inactive' => 'Inactive', 'under_maintenance' => 'Under Maintenance'];

$pageTitle = 'Properties · FixFlow';
$activePage = 'properties';
$topbarTitle = 'Properties';
include __DIR__ . '/../includes/app_header.php';
?>
<div class="page-head">
  <div><h1>Properties</h1><p>Manage your buildings, units, tenant assignments and maintenance history.</p></div>
  <div class="page-actions"><a href="<?= e(url('landlord/property-edit.php')) ?>" class="btn btn-brand"><i class="bi bi-plus-lg"></i> Add Property</a></div>
</div>

<div class="ff-card mb-4">
  <form method="get" action="<?= e(url('landlord/properties.php')) ?>" class="filter-bar" style="border-radius:18px;border-bottom:0">
    <div class="filter-field filter-search"><label for="q">Search properties</label><input type="search" class="form-control" id="q" name="q" value="<?= e($q) ?>" placeholder="Name, address or city"></div>
    <div class="filter-field"><label for="status">Status</label><select class="form-select" id="status" name="status"><option value="">All statuses</option><?php foreach ($statuses as $s): ?><option value="<?= e($s) ?>" <?= $status === $s ? 'selected' : '' ?>><?= e($statusLabels[$s]) ?></option><?php endforeach; ?></select></div>
    <div class="filter-actions"><button type="submit" class="btn btn-brand btn-sm"><i class="bi bi-search"></i> Search</button><a href="<?= e(url('landlord/properties.php')) ?>" class="btn btn-soft btn-sm">Reset</a></div>
  </form>
</div>

<?php if (!$properties): ?>
  <div class="ff-card"><div class="empty-state"><div class="empty-icon"><i class="bi bi-buildings"></i></div><h3><?= ($q !== '' || $status !== '') ? 'No properties match your filters' : 'Add your first property' ?></h3><p><?= ($q !== '' || $status !== '') ? 'Try a different search or clear the filters.' : 'Create a property, add its units and assign tenants to start receiving maintenance requests.' ?></p><?php if ($q !== '' || $status !== ''): ?><a href="<?= e(url('landlord/properties.php')) ?>" class="btn btn-soft btn-sm">Clear filters</a><?php else: ?><a href="<?= e(url('landlord/property-edit.php')) ?>" class="btn btn-brand btn-sm"><i class="bi bi-plus-lg"></i> Add Property</a><?php endif; ?></div></div>
<?php else: ?>
  <div class="d-flex align-items-center justify-content-between gap-2 flex-wrap mb-3"><span class="text-muted-ff" style="font-size:.82rem;font-weight:600">Showing <?= (int) $offset + 1 ?>–<?= (int) $offset + count($properties) ?> of <?= $total ?> propert<?= $total === 1 ? 'y' : 'ies' ?></span></div>
  <div class="row g-4">
    <?php foreach ($properties as $p): $label = $statusLabels[$p['status']] ?? ucfirst($p['status']); $smClass = $p['status'] === 'active' ? 'completed' : ($p['status'] === 'under_maintenance' ? 'in-progress' : 'submitted'); ?>
      <div class="col-md-6 col-xl-4">
        <article class="property-card">
          <div class="property-card-img">
            <img src="<?= e(property_image_url($p['image'])) ?>" alt="<?= e($p['name']) ?>" loading="lazy">
            <span class="status-pill <?= e($smClass) ?>"><?= e($label) ?></span>
          </div>
          <div class="property-card-body">
            <span class="role-pill mb-2 align-self-start"><?= e($p['property_type']) ?></span>
            <h3><?= e($p['name']) ?></h3>
            <p class="prop-address"><i class="bi bi-geo-alt"></i><?= e($p['address']) ?>, <?= e($p['city']) ?></p>
            <div class="prop-facts">
              <span><i class="bi bi-door-open me-1"></i><?= (int) $p['unit_count'] ?> unit<?= (int) $p['unit_count'] === 1 ? '' : 's' ?></span>
              <span><i class="bi bi-people me-1"></i><?= (int) $p['occupied_count'] ?> occupied</span>
              <span><i class="bi bi-clipboard2-pulse me-1"></i><?= (int) $p['open_count'] ?> open</span>
              <span><i class="bi bi-clock-history me-1"></i><?= (int) $p['request_count'] ?> request<?= (int) $p['request_count'] === 1 ? '' : 's' ?></span>
            </div>
            <div class="d-flex gap-2 flex-wrap mt-auto">
              <a href="<?= e(url('landlord/property-view.php?id=' . (int) $p['id'])) ?>" class="btn btn-brand btn-sm">Open property <i class="bi bi-arrow-right"></i></a>
              <a href="<?= e(url('landlord/property-edit.php?id=' . (int) $p['id'])) ?>" class="btn btn-soft btn-sm"><i class="bi bi-pencil"></i> Edit</a>
            </div>
          </div>
        </article>
      </div>
    <?php endforeach; ?>
  </div>
  <?php if ($totalPages > 1): ?>
    <div class="ff-card mt-4"><div class="ff-pagination" style="border-top:0">
      <small>Page <?= $page ?> of <?= $totalPages ?></small>
      <nav aria-label="Property pages"><ul class="pagination">
        <li class="page-item<?= $page <= 1 ? ' disabled' : '' ?>"><a class="page-link" href="?<?= e(query_with(['page' => max(1, $page - 1)])) ?>" aria-label="Previous"><i class="bi bi-chevron-left"></i></a></li>
        <?php foreach (page_range($page, $totalPages) as $pg): ?><li class="page-item<?= $pg === $page ? ' active' : '' ?>"><a class="page-link" href="?<?= e(query_with(['page' => $pg])) ?>"><?= $pg ?></a></li><?php endforeach; ?>
        <li class="page-item<?= $page >= $totalPages ? ' disabled' : '' ?>"><a class="page-link" href="?<?= e(query_with(['page' => min($totalPages, $page + 1)])) ?>" aria-label="Next"><i class="bi bi-chevron-right"></i></a></li>
      </ul></nav>
    </div></div>
  <?php endif; ?>
<?php endif; ?>
<?php include __DIR__ . '/../includes/app_footer.php'; ?>
