<?php
require_once __DIR__ . '/../config/app.php';
$user = require_role('admin');
$userId = (int) $user['id'];

if (is_post()) {
    require_csrf();
    try {
        if (post_str('action') === 'toggle_status') {
            $propertyId = (int) post_str('property_id', '0');
            $stmt = db()->prepare('SELECT id, name, status FROM properties WHERE id = ?');
            $stmt->execute([$propertyId]);
            $property = $stmt->fetch();
            if (!$property) { throw new RuntimeException('Property not found.'); }
            $newStatus = $property['status'] === 'active' ? 'inactive' : 'active';
            db()->prepare('UPDATE properties SET status = ? WHERE id = ?')->execute([$newStatus, $propertyId]);
            log_activity($userId, 'property.status', 'property', $propertyId, $user['full_name'] . ' set ' . $property['name'] . ' to ' . $newStatus . '.');
            flash('success', $property['name'] . ' is now ' . $newStatus . '.');
        } else {
            throw new RuntimeException('Unknown property action.');
        }
    } catch (RuntimeException $e) {
        flash('error', $e->getMessage());
    } catch (Throwable $e) {
        error_log('Admin property action failed: ' . $e->getMessage());
        flash('error', 'The action could not be completed. Please try again.');
    }
    redirect('admin/properties.php');
}

$q = get_str('q');
$statusFilter = get_str('status');
$typeFilter = get_str('type');
$landlordFilter = (int) get_str('landlord', '0');
$types = ['Apartment Building', 'Townhouse', 'Single Family Home', 'Commercial', 'Condo'];
if (!in_array($statusFilter, ['active', 'inactive', 'under_maintenance'], true)) { $statusFilter = ''; }
if (!in_array($typeFilter, $types, true)) { $typeFilter = ''; }
$page = current_page();
$perPage = 8;

$where = ['1 = 1'];
$params = [];
if ($q !== '') { $where[] = '(p.name LIKE ? OR p.address LIKE ? OR p.city LIKE ? OR lu.full_name LIKE ?)'; $like = '%' . $q . '%'; array_push($params, $like, $like, $like, $like); }
if ($statusFilter !== '') { $where[] = 'p.status = ?'; $params[] = $statusFilter; }
if ($typeFilter !== '') { $where[] = 'p.property_type = ?'; $params[] = $typeFilter; }
if ($landlordFilter > 0) { $where[] = 'p.landlord_id = ?'; $params[] = $landlordFilter; }
$whereSql = implode(' AND ', $where);
$baseFrom = 'FROM properties p JOIN users lu ON lu.id = p.landlord_id';
$count = db()->prepare("SELECT COUNT(*) $baseFrom WHERE $whereSql");
$count->execute($params);
$total = (int) $count->fetchColumn();
$totalPages = max(1, (int) ceil($total / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;
$stmt = db()->prepare("SELECT p.*, lu.full_name AS landlord_name, lu.email AS landlord_email, (SELECT COUNT(*) FROM property_units pu WHERE pu.property_id = p.id) AS unit_count, (SELECT COUNT(*) FROM property_units pu WHERE pu.property_id = p.id AND pu.status = 'occupied') AS occupied_count, (SELECT COUNT(*) FROM maintenance_requests r WHERE r.property_id = p.id) AS request_count, (SELECT COUNT(*) FROM maintenance_requests r WHERE r.property_id = p.id AND r.status NOT IN ('completed','rejected')) AS open_count, (SELECT COALESCE(SUM(e.amount),0) FROM maintenance_expenses e WHERE e.property_id = p.id) AS spend $baseFrom WHERE $whereSql ORDER BY p.created_at DESC, p.id DESC LIMIT $perPage OFFSET $offset");
$stmt->execute($params);
$properties = $stmt->fetchAll();

$landlords = db()->query("SELECT id, full_name FROM users WHERE role = 'landlord' ORDER BY full_name")->fetchAll();
$stats = db()->query("SELECT (SELECT COUNT(*) FROM properties) AS total, (SELECT COUNT(*) FROM properties WHERE status = 'active') AS active, (SELECT COUNT(*) FROM properties WHERE status = 'inactive') AS inactive, (SELECT COUNT(*) FROM property_units) AS units, (SELECT COUNT(*) FROM property_units WHERE status = 'occupied') AS occupied")->fetch();
$statusLabels = ['active' => 'Active', 'inactive' => 'Inactive', 'under_maintenance' => 'Under maintenance'];
$statusClasses = ['active' => 'active-pill', 'inactive' => 'active-pill inactive', 'under_maintenance' => 'status-pill in-progress'];

$pageTitle = 'Properties · FixFlow';
$activePage = 'properties';
$topbarTitle = 'Properties';
include __DIR__ . '/../includes/app_header.php';
?>
<div class="page-head">
  <div><h1>Properties</h1><p>Every property on FixFlow, its landlord, occupancy and maintenance workload. Administrators can suspend or reactivate a property.</p></div>
  <div class="page-actions">
    <a href="<?= e(url('admin/requests.php')) ?>" class="btn btn-soft"><i class="bi bi-clipboard2-pulse"></i> All requests</a>
  </div>
</div>

<div class="stat-grid">
  <div class="stat-card"><div class="stat-card-top"><span class="stat-label">Total properties</span><span class="stat-icon navy"><i class="bi bi-buildings"></i></span></div><div class="stat-value"><?= (int) $stats['total'] ?></div><div class="stat-meta">Across all landlords</div></div>
  <div class="stat-card"><div class="stat-card-top"><span class="stat-label">Active properties</span><span class="stat-icon"><i class="bi bi-house-check"></i></span></div><div class="stat-value"><?= (int) $stats['active'] ?></div><div class="stat-meta up"><i class="bi bi-check2-circle"></i> Open for maintenance</div></div>
  <div class="stat-card"><div class="stat-card-top"><span class="stat-label">Inactive properties</span><span class="stat-icon terra"><i class="bi bi-house-slash"></i></span></div><div class="stat-value"><?= (int) $stats['inactive'] ?></div><div class="stat-meta">Suspended from the platform</div></div>
  <div class="stat-card"><div class="stat-card-top"><span class="stat-label">Units occupied</span><span class="stat-icon gold"><i class="bi bi-door-open"></i></span></div><div class="stat-value"><?= (int) $stats['occupied'] ?> <span style="font-size:.9rem;font-weight:700;color:var(--muted)">/ <?= (int) $stats['units'] ?></span></div><div class="stat-meta"><?= (int) $stats['units'] > 0 ? (int) round(((int) $stats['occupied'] / (int) $stats['units']) * 100) : 0 ?>% portfolio occupancy</div></div>
</div>

<div class="ff-card">
  <form method="get" action="<?= e(url('admin/properties.php')) ?>" class="filter-bar">
    <div class="filter-field filter-search"><label for="q">Search</label><input type="search" class="form-control" id="q" name="q" value="<?= e($q) ?>" placeholder="Property, address, city or landlord"></div>
    <div class="filter-field"><label for="landlord">Landlord</label><select class="form-select" id="landlord" name="landlord"><option value="">All landlords</option><?php foreach ($landlords as $l): ?><option value="<?= (int) $l['id'] ?>" <?= $landlordFilter === (int) $l['id'] ? 'selected' : '' ?>><?= e($l['full_name']) ?></option><?php endforeach; ?></select></div>
    <div class="filter-field"><label for="type">Property type</label><select class="form-select" id="type" name="type"><option value="">All types</option><?php foreach ($types as $t): ?><option value="<?= e($t) ?>" <?= $typeFilter === $t ? 'selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?></select></div>
    <div class="filter-field"><label for="status">Status</label><select class="form-select" id="status" name="status"><option value="">All statuses</option><?php foreach ($statusLabels as $s => $label): ?><option value="<?= e($s) ?>" <?= $statusFilter === $s ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></div>
    <div class="filter-actions"><button type="submit" class="btn btn-brand btn-sm"><i class="bi bi-funnel"></i> Apply</button><a href="<?= e(url('admin/properties.php')) ?>" class="btn btn-soft btn-sm">Reset</a></div>
  </form>
  <?php if (!$properties): ?>
    <div class="empty-state"><div class="empty-icon"><i class="bi bi-buildings"></i></div><h3>No properties match your filters</h3><p>Try a different search or reset the filters.</p><a href="<?= e(url('admin/properties.php')) ?>" class="btn btn-soft btn-sm">Reset filters</a></div>
  <?php else: ?>
    <div class="result-count">Showing <?= (int) $offset + 1 ?>–<?= (int) $offset + count($properties) ?> of <?= $total ?> propert<?= $total === 1 ? 'y' : 'ies' ?></div>
    <div class="table-wrap">
      <table class="ff-table">
        <thead><tr><th>Property</th><th>Landlord</th><th>Type</th><th>Units</th><th>Requests</th><th>Maintenance spend</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
        <tbody>
          <?php foreach ($properties as $p): ?>
            <tr>
              <td>
                <span class="table-person">
                  <img src="<?= e(property_image_url($p['image'])) ?>" alt="" style="width:46px;height:42px;object-fit:cover;border-radius:10px;flex:0 0 auto" loading="lazy">
                  <span><span class="cell-title"><?= e($p['name']) ?></span><span class="cell-sub"><?= e($p['address']) ?>, <?= e($p['city']) ?> · #<?= (int) $p['id'] ?></span></span>
                </span>
              </td>
              <td><span class="cell-title" style="font-weight:600"><?= e($p['landlord_name']) ?></span><span class="cell-sub"><?= e($p['landlord_email']) ?></span></td>
              <td><?= e($p['property_type']) ?></td>
              <td><span class="cell-title" style="font-weight:700"><?= (int) $p['occupied_count'] ?> / <?= (int) $p['unit_count'] ?></span><span class="cell-sub">occupied</span></td>
              <td><a class="cell-title" style="font-weight:700" href="<?= e(url('admin/requests.php?property=' . (int) $p['id'])) ?>"><?= (int) $p['request_count'] ?> total</a><span class="cell-sub"><?= (int) $p['open_count'] ?> open</span></td>
              <td class="cell-strong"><?= e(money($p['spend'])) ?></td>
              <td><span class="<?= e($statusClasses[$p['status']] ?? 'active-pill') ?>"><?= e($statusLabels[$p['status']] ?? ucfirst($p['status'])) ?></span></td>
              <td class="text-end">
                <div class="d-inline-flex gap-1">
                  <a href="<?= e(url('admin/requests.php?property=' . (int) $p['id'])) ?>" class="btn btn-soft btn-sm" title="View requests"><i class="bi bi-clipboard2-pulse"></i></a>
                  <form method="post" action="<?= e(url('admin/properties.php')) ?>" class="d-inline">
                    <?= csrf_field() ?><input type="hidden" name="action" value="toggle_status"><input type="hidden" name="property_id" value="<?= (int) $p['id'] ?>">
                    <?php if ($p['status'] === 'active'): ?>
                      <button type="submit" class="btn btn-danger-soft btn-sm" data-confirm="Set <?= e($p['name']) ?> to inactive? Its landlord and tenants will keep their history, but the property is marked as suspended." data-confirm-title="Deactivate property" data-confirm-label="Set inactive"><i class="bi bi-house-slash"></i> Suspend</button>
                    <?php else: ?>
                      <button type="submit" class="btn btn-brand btn-sm" data-confirm="Reactivate <?= e($p['name']) ?>?" data-confirm-title="Activate property" data-confirm-label="Activate" data-confirm-style="brand"><i class="bi bi-house-check"></i> Activate</button>
                    <?php endif; ?>
                  </form>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php if ($totalPages > 1): ?>
      <div class="ff-pagination">
        <small>Page <?= $page ?> of <?= $totalPages ?></small>
        <nav aria-label="Property pages"><ul class="pagination">
          <li class="page-item<?= $page <= 1 ? ' disabled' : '' ?>"><a class="page-link" href="?<?= e(query_with(['page' => max(1, $page - 1)])) ?>" aria-label="Previous"><i class="bi bi-chevron-left"></i></a></li>
          <?php foreach (page_range($page, $totalPages) as $p): ?><li class="page-item<?= $p === $page ? ' active' : '' ?>"><a class="page-link" href="?<?= e(query_with(['page' => $p])) ?>"><?= $p ?></a></li><?php endforeach; ?>
          <li class="page-item<?= $page >= $totalPages ? ' disabled' : '' ?>"><a class="page-link" href="?<?= e(query_with(['page' => min($totalPages, $page + 1)])) ?>" aria-label="Next"><i class="bi bi-chevron-right"></i></a></li>
        </ul></nav>
      </div>
    <?php endif; ?>
  <?php endif; ?>
</div>
<?php include __DIR__ . '/../includes/app_footer.php'; ?>
