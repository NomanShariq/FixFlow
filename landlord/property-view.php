<?php
require_once __DIR__ . '/../config/app.php';
$user = require_role('landlord');
$userId = (int) $user['id'];
$id = (int) get_str('id', '0');
$stmt = db()->prepare('SELECT * FROM properties WHERE id = ? AND landlord_id = ?');
$stmt->execute([$id, $userId]);
$property = $stmt->fetch();
if (!$property) { abort_page(404, 'Property not found', 'This property does not exist or does not belong to your account.'); }

if (is_post()) {
    require_csrf();
    $action = post_str('action');
    try {
        if ($action === 'add_unit') {
            $unitNumber = post_str('unit_number');
            $bedrooms = (int) post_str('bedrooms', '0');
            $bathrooms = (float) post_str('bathrooms', '1');
            $rent = (float) post_str('rent_amount', '0');
            if ($unitNumber === '' || mb_strlen($unitNumber) > 30) { throw new RuntimeException('Enter a unit number or name (up to 30 characters).'); }
            if ($bedrooms < 0 || $bedrooms > 20) { throw new RuntimeException('Bedrooms must be between 0 and 20.'); }
            if ($bathrooms < 0 || $bathrooms > 20) { throw new RuntimeException('Bathrooms must be between 0 and 20.'); }
            if ($rent < 0 || $rent > 1000000) { throw new RuntimeException('Enter a valid monthly rent.'); }
            $check = db()->prepare('SELECT id FROM property_units WHERE property_id = ? AND unit_number = ?');
            $check->execute([$id, $unitNumber]);
            if ($check->fetch()) { throw new RuntimeException('A unit with that number already exists at this property.'); }
            db()->prepare('INSERT INTO property_units (property_id, unit_number, bedrooms, bathrooms, rent_amount, status) VALUES (?, ?, ?, ?, ?, ?)')->execute([$id, $unitNumber, $bedrooms, $bathrooms, $rent, 'vacant']);
            log_activity($userId, 'unit.created', 'property', $id, $user['full_name'] . ' added unit ' . $unitNumber . ' to ' . $property['name'] . '.');
            flash('success', 'Unit ' . $unitNumber . ' added.');
        } elseif ($action === 'delete_unit') {
            $unitId = (int) post_str('unit_id', '0');
            $u = db()->prepare('SELECT * FROM property_units WHERE id = ? AND property_id = ?');
            $u->execute([$unitId, $id]);
            $unit = $u->fetch();
            if (!$unit) { throw new RuntimeException('Unit not found at this property.'); }
            $a = db()->prepare('SELECT COUNT(*) FROM tenant_assignments WHERE unit_id = ?');
            $a->execute([$unitId]);
            $r = db()->prepare('SELECT COUNT(*) FROM maintenance_requests WHERE unit_id = ?');
            $r->execute([$unitId]);
            if ((int) $a->fetchColumn() > 0 || (int) $r->fetchColumn() > 0) { throw new RuntimeException('This unit has tenant history or maintenance records, so it cannot be deleted.'); }
            db()->prepare('DELETE FROM property_units WHERE id = ?')->execute([$unitId]);
            log_activity($userId, 'unit.deleted', 'property', $id, $user['full_name'] . ' deleted unit ' . $unit['unit_number'] . ' from ' . $property['name'] . '.');
            flash('success', 'Unit ' . $unit['unit_number'] . ' deleted.');
        } elseif ($action === 'assign_tenant') {
            $unitId = (int) post_str('unit_id', '0');
            $tenantId = (int) post_str('tenant_id', '0');
            $u = db()->prepare('SELECT * FROM property_units WHERE id = ? AND property_id = ?');
            $u->execute([$unitId, $id]);
            $unit = $u->fetch();
            if (!$unit) { throw new RuntimeException('Choose a unit at this property.'); }
            $active = db()->prepare("SELECT COUNT(*) FROM tenant_assignments WHERE unit_id = ? AND status = 'active'");
            $active->execute([$unitId]);
            if ((int) $active->fetchColumn() > 0) { throw new RuntimeException('That unit already has an active tenant. Unassign the current tenant first.'); }
            $t = db()->prepare("SELECT id, full_name FROM users WHERE id = ? AND role = 'tenant' AND status = 'active'");
            $t->execute([$tenantId]);
            $tenant = $t->fetch();
            if (!$tenant) { throw new RuntimeException('Choose an active tenant account.'); }
            $pdo = db();
            $pdo->beginTransaction();
            $pdo->prepare("INSERT INTO tenant_assignments (unit_id, tenant_id, assigned_by, start_date, status) VALUES (?, ?, ?, CURDATE(), 'active')")->execute([$unitId, $tenantId, $userId]);
            $pdo->prepare("UPDATE property_units SET status = 'occupied' WHERE id = ?")->execute([$unitId]);
            $pdo->commit();
            notify_user($tenantId, 'request_update', 'You were assigned to ' . $property['name'], $user['full_name'] . ' assigned you to Unit ' . $unit['unit_number'] . ' at ' . $property['name'] . ', ' . $property['city'] . '. You can now submit maintenance requests.', 'tenant/dashboard.php');
            log_activity($userId, 'tenant.assigned', 'property', $id, $user['full_name'] . ' assigned ' . $tenant['full_name'] . ' to unit ' . $unit['unit_number'] . ' at ' . $property['name'] . '.');
            flash('success', $tenant['full_name'] . ' was assigned to Unit ' . $unit['unit_number'] . ' and notified.');
        } elseif ($action === 'unassign_tenant') {
            $assignmentId = (int) post_str('assignment_id', '0');
            $a = db()->prepare('SELECT ta.*, pu.unit_number, tu.full_name AS tenant_name FROM tenant_assignments ta JOIN property_units pu ON pu.id = ta.unit_id JOIN users tu ON tu.id = ta.tenant_id WHERE ta.id = ? AND pu.property_id = ?');
            $a->execute([$assignmentId, $id]);
            $assignment = $a->fetch();
            if (!$assignment || $assignment['status'] !== 'active') { throw new RuntimeException('Active tenant assignment not found at this property.'); }
            $pdo = db();
            $pdo->beginTransaction();
            $pdo->prepare("UPDATE tenant_assignments SET status = 'ended', end_date = CURDATE() WHERE id = ?")->execute([$assignmentId]);
            $pdo->prepare("UPDATE property_units SET status = 'vacant' WHERE id = ? AND NOT EXISTS (SELECT 1 FROM tenant_assignments WHERE unit_id = ? AND status = 'active')")->execute([$assignment['unit_id'], $assignment['unit_id']]);
            $pdo->commit();
            notify_user((int) $assignment['tenant_id'], 'request_update', 'Your tenancy assignment ended', 'Your assignment to Unit ' . $assignment['unit_number'] . ' at ' . $property['name'] . ' was ended by ' . $user['full_name'] . '. Contact your landlord if you have questions.', 'tenant/dashboard.php');
            log_activity($userId, 'tenant.unassigned', 'property', $id, $user['full_name'] . ' ended ' . $assignment['tenant_name'] . '\'s assignment to unit ' . $assignment['unit_number'] . '.');
            flash('success', $assignment['tenant_name'] . ' was unassigned from Unit ' . $assignment['unit_number'] . '.');
        } elseif ($action === 'delete_property') {
            $check = db()->prepare('SELECT COUNT(*) FROM maintenance_requests WHERE property_id = ?');
            $check->execute([$id]);
            if ((int) $check->fetchColumn() > 0) { throw new RuntimeException('This property has maintenance history and cannot be deleted. Set its status to Inactive instead.'); }
            db()->prepare('DELETE FROM properties WHERE id = ? AND landlord_id = ?')->execute([$id, $userId]);
            log_activity($userId, 'property.deleted', 'property', $id, $user['full_name'] . ' deleted property ' . $property['name'] . '.');
            flash('success', 'Property deleted.');
            redirect('landlord/properties.php');
        } else {
            throw new RuntimeException('Unknown property action.');
        }
    } catch (RuntimeException $e) {
        if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) { $pdo->rollBack(); }
        flash('error', $e->getMessage());
    } catch (Throwable $e) {
        if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) { $pdo->rollBack(); }
        error_log('Property action failed: ' . $e->getMessage());
        flash('error', 'The action could not be completed. Please try again.');
    }
    redirect('landlord/property-view.php?id=' . $id);
}

$uStmt = db()->prepare("SELECT pu.*, ta.id AS assignment_id, ta.tenant_id, ta.start_date, u.full_name AS tenant_name, u.email AS tenant_email, u.phone AS tenant_phone, (SELECT COUNT(*) FROM maintenance_requests r WHERE r.unit_id = pu.id) AS request_count FROM property_units pu LEFT JOIN tenant_assignments ta ON ta.unit_id = pu.id AND ta.status = 'active' LEFT JOIN users u ON u.id = ta.tenant_id WHERE pu.property_id = ? ORDER BY pu.unit_number + 0, pu.unit_number");
$uStmt->execute([$id]);
$units = $uStmt->fetchAll();
$vacantUnits = array_values(array_filter($units, static fn($u) => empty($u['assignment_id'])));
$tenants = db()->query("SELECT id, full_name, email FROM users WHERE role = 'tenant' AND status = 'active' ORDER BY full_name")->fetchAll();

$rStmt = db()->prepare("SELECT r.*, c.name AS category_name, tu.full_name AS tenant_name, pu.unit_number, tech.full_name AS technician_name FROM maintenance_requests r JOIN users tu ON tu.id = r.tenant_id LEFT JOIN maintenance_categories c ON c.id = r.category_id LEFT JOIN property_units pu ON pu.id = r.unit_id LEFT JOIN technician_assignments ta ON ta.request_id = r.id LEFT JOIN users tech ON tech.id = ta.technician_id WHERE r.property_id = ? ORDER BY r.created_at DESC, r.id DESC LIMIT 8");
$rStmt->execute([$id]);
$requests = $rStmt->fetchAll();

$statStmt = db()->prepare("SELECT (SELECT COUNT(*) FROM maintenance_requests WHERE property_id = ?) AS total_requests, (SELECT COUNT(*) FROM maintenance_requests WHERE property_id = ? AND status NOT IN ('completed','rejected')) AS open_requests, (SELECT COALESCE(SUM(amount),0) FROM maintenance_expenses WHERE property_id = ?) AS total_spend");
$statStmt->execute([$id, $id, $id]);
$pstats = $statStmt->fetch();
$occupied = count(array_filter($units, static fn($u) => !empty($u['assignment_id'])));
$statusLabels = ['active' => 'Active', 'inactive' => 'Inactive', 'under_maintenance' => 'Under Maintenance'];
$smClass = $property['status'] === 'active' ? 'completed' : ($property['status'] === 'under_maintenance' ? 'in-progress' : 'submitted');
$pageTitle = $property['name'] . ' · FixFlow';
$activePage = 'properties';
$topbarTitle = $property['name'];
$topbarCrumb = 'Landlord workspace · Properties';
include __DIR__ . '/../includes/app_header.php';
?>
<div class="mb-3"><a href="<?= e(url('landlord/properties.php')) ?>" class="head-link" style="font-size:.84rem;font-weight:800"><i class="bi bi-arrow-left"></i> Back to properties</a></div>

<div class="ff-card mb-4" style="overflow:hidden">
  <div class="row g-0">
    <div class="col-lg-4"><img src="<?= e(property_image_url($property['image'])) ?>" alt="<?= e($property['name']) ?>" style="width:100%;height:100%;min-height:230px;object-fit:cover"></div>
    <div class="col-lg-8">
      <div class="ff-card-body" style="padding:26px 28px">
        <div class="d-flex align-items-start justify-content-between gap-3 flex-wrap mb-2">
          <div>
            <div class="request-badges mb-2"><span class="status-pill <?= e($smClass) ?>"><?= e($statusLabels[$property['status']] ?? ucfirst($property['status'])) ?></span><span class="role-pill"><?= e($property['property_type']) ?></span></div>
            <h1 style="font-family:var(--font-serif);font-weight:500;font-size:2rem;margin-bottom:5px"><?= e($property['name']) ?></h1>
            <p class="text-muted-ff mb-0"><i class="bi bi-geo-alt me-1"></i><?= e($property['address']) ?>, <?= e($property['city']) ?></p>
          </div>
          <div class="d-flex gap-2 flex-wrap">
            <a href="<?= e(url('landlord/property-edit.php?id=' . $id)) ?>" class="btn btn-soft btn-sm"><i class="bi bi-pencil"></i> Edit property</a>
            <form method="post" action="<?= e(url('landlord/property-view.php?id=' . $id)) ?>">
              <?= csrf_field() ?><input type="hidden" name="action" value="delete_property">
              <button type="submit" class="btn btn-danger-soft btn-sm" data-confirm="Delete this property permanently? This is only possible when it has no maintenance history." data-confirm-title="Delete property" data-confirm-label="Delete property"><i class="bi bi-trash3"></i> Delete</button>
            </form>
          </div>
        </div>
        <p class="text-muted-ff" style="font-size:.9rem;max-width:720px"><?= $property['description'] ? e($property['description']) : 'No description has been added for this property yet.' ?></p>
        <?php if (count($units) !== (int) $property['total_units']): ?><div class="ff-alert warning mb-0"><i class="bi bi-info-circle"></i><div><?= count($units) ?> unit record<?= count($units) === 1 ? '' : 's' ?> created for a property configured with <?= (int) $property['total_units'] ?> total units. <a href="<?= e(url('landlord/property-edit.php?id=' . $id)) ?>" class="fw-bold">Update the total</a> or add the remaining units below.</div></div><?php endif; ?>
      </div>
    </div>
  </div>
</div>

<div class="stat-grid">
  <div class="stat-card"><div class="stat-card-top"><span class="stat-label">Units created</span><span class="stat-icon"><i class="bi bi-door-open"></i></span></div><div class="stat-value"><?= count($units) ?></div><div class="stat-meta">Configured: <?= (int) $property['total_units'] ?></div></div>
  <div class="stat-card"><div class="stat-card-top"><span class="stat-label">Occupied units</span><span class="stat-icon gold"><i class="bi bi-people"></i></span></div><div class="stat-value"><?= $occupied ?></div><div class="stat-meta"><?= count($vacantUnits) ?> vacant</div></div>
  <div class="stat-card"><div class="stat-card-top"><span class="stat-label">Open requests</span><span class="stat-icon terra"><i class="bi bi-clipboard2-pulse"></i></span></div><div class="stat-value"><?= (int) $pstats['open_requests'] ?></div><div class="stat-meta"><?= (int) $pstats['total_requests'] ?> total request<?= (int) $pstats['total_requests'] === 1 ? '' : 's' ?></div></div>
  <div class="stat-card"><div class="stat-card-top"><span class="stat-label">Maintenance spend</span><span class="stat-icon navy"><i class="bi bi-receipt"></i></span></div><div class="stat-value"><?= e(money($pstats['total_spend'])) ?></div><div class="stat-meta">Across recorded expenses</div></div>
</div>

<div class="row g-4">
  <div class="col-xl-8">
    <div class="stack">
      <div class="ff-card">
        <div class="ff-card-head"><div><h2>Units &amp; tenants</h2><p>Assign tenants, review occupancy and manage unit records.</p></div><span class="role-pill"><?= count($units) ?> unit<?= count($units) === 1 ? '' : 's' ?></span></div>
        <div class="ff-card-body ff-card-body-flush">
          <?php if (!$units): ?>
            <div class="empty-state"><div class="empty-icon"><i class="bi bi-door-closed"></i></div><h3>No units yet</h3><p>Add the first unit below, then assign a tenant to it.</p></div>
          <?php else: ?>
            <div class="table-wrap">
              <table class="ff-table">
                <thead><tr><th>Unit</th><th>Layout</th><th>Rent</th><th>Status</th><th>Tenant</th><th>Actions</th></tr></thead>
                <tbody>
                  <?php foreach ($units as $u): ?>
                    <tr>
                      <td><span class="cell-title">Unit <?= e($u['unit_number']) ?></span><span class="cell-sub">#<?= (int) $u['id'] ?></span></td>
                      <td class="cell-nowrap"><?= (int) $u['bedrooms'] ?> bed · <?= e((string) (float) $u['bathrooms']) ?> bath</td>
                      <td class="cell-strong"><?= e(money($u['rent_amount'])) ?><span class="fw-normal text-muted-ff" style="font-size:.7rem">/mo</span></td>
                      <td><span class="status-pill <?= !empty($u['assignment_id']) ? 'completed' : 'submitted' ?>"><?= !empty($u['assignment_id']) ? 'Occupied' : 'Vacant' ?></span></td>
                      <td>
                        <?php if (!empty($u['assignment_id'])): ?>
                          <span class="cell-title"><?= e($u['tenant_name']) ?></span><span class="cell-sub"><?= e($u['tenant_email']) ?><?= $u['tenant_phone'] ? ' · ' . e($u['tenant_phone']) : '' ?> · since <?= e(format_date($u['start_date'], 'M Y')) ?></span>
                        <?php else: ?><span class="text-muted-ff">No tenant assigned</span><?php endif; ?>
                      </td>
                      <td>
                        <div class="d-flex gap-1 flex-wrap">
                          <?php if (!empty($u['assignment_id'])): ?>
                            <form method="post" action="<?= e(url('landlord/property-view.php?id=' . $id)) ?>">
                              <?= csrf_field() ?><input type="hidden" name="action" value="unassign_tenant"><input type="hidden" name="assignment_id" value="<?= (int) $u['assignment_id'] ?>">
                              <button type="submit" class="btn btn-soft btn-sm" data-confirm="Unassign <?= e($u['tenant_name']) ?> from Unit <?= e($u['unit_number']) ?>? The tenant will be notified." data-confirm-title="Unassign tenant" data-confirm-label="Unassign tenant">Unassign</button>
                            </form>
                          <?php elseif ((int) $u['request_count'] === 0): ?>
                            <form method="post" action="<?= e(url('landlord/property-view.php?id=' . $id)) ?>">
                              <?= csrf_field() ?><input type="hidden" name="action" value="delete_unit"><input type="hidden" name="unit_id" value="<?= (int) $u['id'] ?>">
                              <button type="submit" class="btn btn-danger-soft btn-sm" data-confirm="Delete Unit <?= e($u['unit_number']) ?>? This cannot be undone." data-confirm-title="Delete unit" data-confirm-label="Delete unit" aria-label="Delete unit <?= e($u['unit_number']) ?>"><i class="bi bi-trash3"></i></button>
                            </form>
                          <?php else: ?><span class="text-muted-ff" style="font-size:.72rem">History kept</span><?php endif; ?>
                        </div>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        </div>
        <div style="border-top:1px solid var(--border);background:#fcfbf8;padding:18px 22px;border-radius:0 0 18px 18px">
          <p class="form-section-title mb-3">Add a unit</p>
          <form method="post" action="<?= e(url('landlord/property-view.php?id=' . $id)) ?>" class="row g-2 align-items-end">
            <?= csrf_field() ?><input type="hidden" name="action" value="add_unit">
            <div class="col-6 col-md-2"><label class="form-label" for="unit_number">Unit no.</label><input type="text" class="form-control" id="unit_number" name="unit_number" required maxlength="30" placeholder="e.g. 3A"></div>
            <div class="col-6 col-md-2"><label class="form-label" for="bedrooms">Beds</label><input type="number" class="form-control" id="bedrooms" name="bedrooms" required min="0" max="20" value="1"></div>
            <div class="col-6 col-md-2"><label class="form-label" for="bathrooms">Baths</label><input type="number" class="form-control" id="bathrooms" name="bathrooms" required min="0" max="20" step="0.5" value="1"></div>
            <div class="col-6 col-md-3"><label class="form-label" for="rent_amount">Monthly rent</label><input type="number" class="form-control" id="rent_amount" name="rent_amount" required min="0" max="1000000" step="0.01" placeholder="1500"></div>
            <div class="col-12 col-md-3 d-grid"><button type="submit" class="btn btn-brand"><i class="bi bi-plus-lg"></i> Add unit</button></div>
          </form>
        </div>
      </div>

      <div class="ff-card">
        <div class="ff-card-head"><div><h2>Maintenance history</h2><p>The latest requests recorded at this property.</p></div><a class="head-link" href="<?= e(url('landlord/requests.php?property=' . $id)) ?>">View all <i class="bi bi-arrow-right"></i></a></div>
        <div class="ff-card-body ff-card-body-flush">
          <?php if (!$requests): ?>
            <div class="empty-state empty-state-sm"><div class="empty-icon"><i class="bi bi-clipboard2"></i></div><h3>No maintenance history</h3><p>Requests from tenants at this property will appear here.</p></div>
          <?php else: ?>
            <div class="table-wrap"><table class="ff-table"><thead><tr><th>Request</th><th>Unit</th><th>Tenant</th><th>Status</th><th>Date</th><th></th></tr></thead><tbody>
              <?php foreach ($requests as $r): $sm = status_meta($r['status']); ?>
                <tr><td><a class="cell-title" href="<?= e(url('request.php?id=' . (int) $r['id'])) ?>"><?= e($r['title']) ?></a><span class="cell-sub">#<?= (int) $r['id'] ?> · <?= e($r['category_name'] ?: 'Uncategorised') ?></span></td><td><?= $r['unit_number'] ? e($r['unit_number']) : '—' ?></td><td><?= e($r['tenant_name']) ?></td><td><span class="status-pill <?= e($sm['class']) ?>"><?= e($sm['label']) ?></span></td><td class="cell-nowrap"><?= e(format_date($r['created_at'], 'M j, Y')) ?></td><td class="text-end"><a href="<?= e(url('request.php?id=' . (int) $r['id'])) ?>" class="btn btn-soft btn-sm">View</a></td></tr>
              <?php endforeach; ?>
            </tbody></table></div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>

  <div class="col-xl-4">
    <div class="stack">
      <div class="ff-card">
        <div class="ff-card-head"><div><h2>Assign a tenant</h2><p>Connect a registered tenant to a vacant unit.</p></div></div>
        <div class="ff-card-body">
          <?php if (!$vacantUnits): ?>
            <div class="ff-alert info mb-0"><i class="bi bi-info-circle"></i><div>There are no vacant units right now. Unassign a tenant or add a new unit first.</div></div>
          <?php elseif (!$tenants): ?>
            <div class="ff-alert warning mb-0"><i class="bi bi-exclamation-triangle"></i><div>No active tenant accounts exist yet. A tenant can register from the public website.</div></div>
          <?php else: ?>
            <form method="post" action="<?= e(url('landlord/property-view.php?id=' . $id)) ?>">
              <?= csrf_field() ?><input type="hidden" name="action" value="assign_tenant">
              <label class="form-label" for="assign_unit">Unit</label>
              <select class="form-select mb-3" id="assign_unit" name="unit_id" required><option value="">Choose a vacant unit</option><?php foreach ($vacantUnits as $u): ?><option value="<?= (int) $u['id'] ?>">Unit <?= e($u['unit_number']) ?> · <?= e(money($u['rent_amount'])) ?>/mo</option><?php endforeach; ?></select>
              <label class="form-label" for="assign_tenant">Tenant</label>
              <select class="form-select mb-3" id="assign_tenant" name="tenant_id" required><option value="">Choose a tenant</option><?php foreach ($tenants as $t): ?><option value="<?= (int) $t['id'] ?>"><?= e($t['full_name']) ?> · <?= e($t['email']) ?></option><?php endforeach; ?></select>
              <button type="submit" class="btn btn-brand w-100" data-confirm="Assign this tenant to the selected unit? They will be notified and can then submit requests." data-confirm-title="Assign tenant" data-confirm-label="Assign tenant" data-confirm-style="brand"><i class="bi bi-person-plus"></i> Assign tenant</button>
            </form>
            <p class="form-hint mb-0 mt-2">Only registered tenant accounts are listed. New tenants can sign up from the registration page.</p>
          <?php endif; ?>
        </div>
      </div>
      <div class="ff-card">
        <div class="ff-card-head"><div><h2>Property tools</h2></div></div>
        <div class="ff-card-body">
          <div class="d-grid gap-2">
            <a href="<?= e(url('landlord/expenses.php?property=' . $id)) ?>" class="btn btn-soft"><i class="bi bi-receipt"></i> Property expenses</a>
            <a href="<?= e(url('landlord/requests.php?property=' . $id)) ?>" class="btn btn-soft"><i class="bi bi-clipboard2-pulse"></i> All maintenance requests</a>
            <a href="<?= e(url('landlord/analytics.php')) ?>" class="btn btn-soft"><i class="bi bi-bar-chart-line"></i> Portfolio analytics</a>
          </div>
          <div class="notice-demo mt-3"><i class="bi bi-shield-check"></i> Deleting a property is blocked when maintenance history exists, so records stay reliable for reporting.</div>
        </div>
      </div>
    </div>
  </div>
</div>
<?php include __DIR__ . '/../includes/app_footer.php'; ?>
