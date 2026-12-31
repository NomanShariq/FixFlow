<?php
require_once __DIR__ . '/../config/app.php';
$user = require_role('landlord');
$userId = (int) $user['id'];

$stmt = db()->prepare("SELECT
  (SELECT COUNT(*) FROM properties WHERE landlord_id = ?) AS properties,
  (SELECT COUNT(*) FROM property_units pu JOIN properties p ON p.id = pu.property_id WHERE p.landlord_id = ?) AS units,
  (SELECT COUNT(DISTINCT ta.tenant_id) FROM tenant_assignments ta JOIN property_units pu ON pu.id = ta.unit_id JOIN properties p ON p.id = pu.property_id WHERE p.landlord_id = ? AND ta.status = 'active') AS tenants");
$stmt->execute([$userId, $userId, $userId]);
$overview = $stmt->fetch();

$stmt = db()->prepare("SELECT COUNT(*) AS total, COALESCE(SUM(r.status IN ('submitted','under_review','approved')),0) AS pending, COALESCE(SUM(r.status IN ('assigned','in_progress')),0) AS active, COALESCE(SUM(r.status = 'completed'),0) AS completed FROM maintenance_requests r JOIN properties p ON p.id = r.property_id WHERE p.landlord_id = ?");
$stmt->execute([$userId]);
$reqStats = $stmt->fetch();

$stmt = db()->prepare("SELECT COALESCE(SUM(amount),0) AS total, COALESCE(SUM(CASE WHEN expense_date >= DATE_FORMAT(CURDATE(), '%Y-%m-01') THEN amount ELSE 0 END),0) AS month_total FROM maintenance_expenses WHERE landlord_id = ?");
$stmt->execute([$userId]);
$spend = $stmt->fetch();

$statusStmt = db()->prepare("SELECT r.status, COUNT(*) AS c FROM maintenance_requests r JOIN properties p ON p.id = r.property_id WHERE p.landlord_id = ? GROUP BY r.status");
$statusStmt->execute([$userId]);
$statusCounts = [];
foreach ($statusStmt->fetchAll() as $row) { $statusCounts[$row['status']] = (int) $row['c']; }
$chartStatuses = ['submitted', 'under_review', 'approved', 'assigned', 'in_progress', 'completed', 'rejected'];
$chartLabels = []; $chartData = [];
foreach ($chartStatuses as $s) { if (($statusCounts[$s] ?? 0) > 0) { $chartLabels[] = status_meta($s)['label']; $chartData[] = $statusCounts[$s]; } }
if (!$chartData) { $chartLabels = ['No requests yet']; $chartData = [1]; }

$stmt = db()->prepare("SELECT r.*, c.name AS category_name, c.icon AS category_icon, p.name AS property_name, pu.unit_number, tu.full_name AS tenant_name, ta.status AS assignment_status, tech.full_name AS technician_name FROM maintenance_requests r JOIN properties p ON p.id = r.property_id JOIN users tu ON tu.id = r.tenant_id LEFT JOIN property_units pu ON pu.id = r.unit_id LEFT JOIN maintenance_categories c ON c.id = r.category_id LEFT JOIN technician_assignments ta ON ta.request_id = r.id LEFT JOIN users tech ON tech.id = ta.technician_id WHERE p.landlord_id = ? ORDER BY r.created_at DESC, r.id DESC LIMIT 6");
$stmt->execute([$userId]);
$recent = $stmt->fetchAll();

$stmt = db()->prepare("SELECT p.*, (SELECT COUNT(*) FROM property_units pu WHERE pu.property_id = p.id) AS unit_count, (SELECT COUNT(*) FROM property_units pu WHERE pu.property_id = p.id AND pu.status = 'occupied') AS occupied_count, (SELECT COUNT(*) FROM maintenance_requests r WHERE r.property_id = p.id AND r.status NOT IN ('completed','rejected')) AS open_count FROM properties p WHERE p.landlord_id = ? ORDER BY p.created_at DESC LIMIT 3");
$stmt->execute([$userId]);
$properties = $stmt->fetchAll();

$stmt = db()->prepare("SELECT mu.*, r.title AS request_title, r.id AS request_id FROM maintenance_updates mu JOIN maintenance_requests r ON r.id = mu.request_id JOIN properties p ON p.id = r.property_id WHERE p.landlord_id = ? ORDER BY mu.created_at DESC, mu.id DESC LIMIT 6");
$stmt->execute([$userId]);
$activity = $stmt->fetchAll();

$currency = setting('currency_symbol', '$');
$pageTitle = 'Landlord Dashboard · FixFlow';
$activePage = 'dashboard';
$topbarTitle = 'Overview';
$useCharts = true;
$inlineScript = 'const statusChart = new Chart(document.getElementById("statusChart"), {type: "doughnut", data: {labels: ' . json_encode($chartLabels) . ', datasets: [{data: ' . json_encode($chartData) . ', backgroundColor: ["#647383", "#C6A66B", "#6f9e88", "#3f6078", "#d9a85a", "#123D32", "#B65E48"], borderWidth: 0, hoverOffset: 5}]}, options: {maintainAspectRatio: false, cutout: "68%", plugins: {legend: {position: "bottom", labels: {boxWidth: 9, boxHeight: 9, usePointStyle: true, pointStyle: "circle", font: {family: "Manrope", size: 11}, padding: 13}}}}});';
include __DIR__ . '/../includes/app_header.php';
?>
<div class="welcome-banner">
  <div>
    <p class="eyebrow">Landlord workspace</p>
    <h1>Good to see you, <?= e(explode(' ', $user['full_name'])[0]) ?>.</h1>
    <p>You have <strong><?= (int) $reqStats['pending'] ?></strong> request<?= (int) $reqStats['pending'] === 1 ? '' : 's' ?> waiting for review or assignment, and <strong><?= (int) $reqStats['active'] ?></strong> active repair<?= (int) $reqStats['active'] === 1 ? '' : 's' ?> across <?= (int) $overview['properties'] ?> propert<?= (int) $overview['properties'] === 1 ? 'y' : 'ies' ?>.</p>
  </div>
  <div class="welcome-actions">
    <a href="<?= e(url('landlord/property-edit.php')) ?>" class="btn btn-gold"><i class="bi bi-plus-lg"></i> Add property</a>
    <a href="<?= e(url('landlord/requests.php')) ?>" class="btn btn-light-soft">View maintenance</a>
  </div>
</div>

<div class="stat-grid">
  <div class="stat-card"><a class="stat-link" href="<?= e(url('landlord/properties.php')) ?>" aria-label="View properties"></a><div class="stat-card-top"><span class="stat-label">Total properties</span><span class="stat-icon"><i class="bi bi-buildings"></i></span></div><div class="stat-value"><?= (int) $overview['properties'] ?></div><div class="stat-meta">Across your portfolio</div></div>
  <div class="stat-card"><a class="stat-link" href="<?= e(url('landlord/properties.php')) ?>" aria-label="View units"></a><div class="stat-card-top"><span class="stat-label">Total units</span><span class="stat-icon navy"><i class="bi bi-door-open"></i></span></div><div class="stat-value"><?= (int) $overview['units'] ?></div><div class="stat-meta">Configured property units</div></div>
  <div class="stat-card"><a class="stat-link" href="<?= e(url('landlord/properties.php')) ?>" aria-label="View tenants"></a><div class="stat-card-top"><span class="stat-label">Total tenants</span><span class="stat-icon gold"><i class="bi bi-people"></i></span></div><div class="stat-value"><?= (int) $overview['tenants'] ?></div><div class="stat-meta">Active unit assignments</div></div>
  <div class="stat-card"><a class="stat-link" href="<?= e(url('landlord/requests.php?status=submitted')) ?>" aria-label="View pending requests"></a><div class="stat-card-top"><span class="stat-label">Pending requests</span><span class="stat-icon terra"><i class="bi bi-hourglass-split"></i></span></div><div class="stat-value"><?= (int) $reqStats['pending'] ?></div><div class="stat-meta warn"><i class="bi bi-clock"></i> Waiting for your review</div></div>
</div>
<div class="stat-grid">
  <div class="stat-card"><a class="stat-link" href="<?= e(url('landlord/requests.php')) ?>" aria-label="View active repairs"></a><div class="stat-card-top"><span class="stat-label">Active repairs</span><span class="stat-icon blue"><i class="bi bi-tools"></i></span></div><div class="stat-value"><?= (int) $reqStats['active'] ?></div><div class="stat-meta"><i class="bi bi-person-check"></i> Assigned or in progress</div></div>
  <div class="stat-card"><a class="stat-link" href="<?= e(url('landlord/requests.php?status=completed')) ?>" aria-label="View completed repairs"></a><div class="stat-card-top"><span class="stat-label">Completed repairs</span><span class="stat-icon"><i class="bi bi-patch-check"></i></span></div><div class="stat-value"><?= (int) $reqStats['completed'] ?></div><div class="stat-meta up"><i class="bi bi-check2-circle"></i> Resolved and documented</div></div>
  <div class="stat-card"><a class="stat-link" href="<?= e(url('landlord/expenses.php')) ?>" aria-label="View monthly spending"></a><div class="stat-card-top"><span class="stat-label">Monthly maintenance spending</span><span class="stat-icon gold"><i class="bi bi-calendar3"></i></span></div><div class="stat-value"><?= e($currency . number_format((float) $spend['month_total'], 0)) ?></div><div class="stat-meta">Current calendar month</div></div>
  <div class="stat-card"><a class="stat-link" href="<?= e(url('landlord/expenses.php')) ?>" aria-label="View total spending"></a><div class="stat-card-top"><span class="stat-label">Total maintenance spending</span><span class="stat-icon navy"><i class="bi bi-cash-stack"></i></span></div><div class="stat-value"><?= e($currency . number_format((float) $spend['total'], 0)) ?></div><div class="stat-meta">Across all recorded expenses</div></div>
</div>

<div class="dash-grid">
  <div class="ff-card">
    <div class="ff-card-head"><div><h2>Recent maintenance requests</h2><p>The newest reports across your properties.</p></div><a class="head-link" href="<?= e(url('landlord/requests.php')) ?>">View all <i class="bi bi-arrow-right"></i></a></div>
    <div class="ff-card-body ff-card-body-flush">
      <?php if (!$recent): ?>
        <div class="empty-state"><div class="empty-icon"><i class="bi bi-clipboard2-plus"></i></div><h3>No maintenance requests yet</h3><p>Once a tenant reports an issue, it will appear here for review.</p><a href="<?= e(url('landlord/properties.php')) ?>" class="btn btn-soft btn-sm">Manage properties</a></div>
      <?php else: ?>
        <div class="table-wrap">
          <table class="ff-table">
            <thead><tr><th>Request</th><th>Tenant</th><th>Priority</th><th>Status</th><th>Technician</th><th></th></tr></thead>
            <tbody>
              <?php foreach ($recent as $r): $sm = status_meta($r['status']); $pm = priority_meta($r['priority']); ?>
                <tr>
                  <td><a class="cell-title" href="<?= e(url('request.php?id=' . (int) $r['id'])) ?>"><?= e($r['title']) ?></a><span class="cell-sub">#<?= (int) $r['id'] ?> · <?= e($r['property_name']) ?><?= $r['unit_number'] ? ', ' . e($r['unit_number']) : '' ?> · <?= e(time_ago($r['created_at'])) ?></span></td>
                  <td><span class="table-person"><span class="user-avatar"><?= e(initials($r['tenant_name'])) ?></span><span class="cell-title" style="font-weight:600"><?= e($r['tenant_name']) ?></span></span></td>
                  <td><span class="priority-pill <?= e($pm['class']) ?>"><?= e($pm['label']) ?></span></td>
                  <td><span class="status-pill <?= e($sm['class']) ?>"><?= e($sm['label']) ?></span></td>
                  <td><?= $r['technician_name'] ? e($r['technician_name']) : '<span class="text-muted-ff">Not assigned</span>' ?></td>
                  <td class="text-end"><a href="<?= e(url('request.php?id=' . (int) $r['id'])) ?>" class="btn btn-soft btn-sm">Review</a></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <div class="stack">
    <div class="ff-card">
      <div class="ff-card-head"><div><h2>Requests by status</h2><p>Live workload across the portfolio.</p></div><a class="head-link" href="<?= e(url('landlord/analytics.php')) ?>">Analytics <i class="bi bi-arrow-right"></i></a></div>
      <div class="ff-card-body"><div class="chart-box chart-box-sm"><canvas id="statusChart" aria-label="Doughnut chart of requests by status" role="img"></canvas></div></div>
    </div>
    <div class="ff-card">
      <div class="ff-card-head"><div><h2>Your properties</h2><p>Occupancy at a glance.</p></div><a class="head-link" href="<?= e(url('landlord/properties.php')) ?>">All properties <i class="bi bi-arrow-right"></i></a></div>
      <div class="ff-card-body">
        <?php if (!$properties): ?><div class="empty-state empty-state-sm"><div class="empty-icon"><i class="bi bi-buildings"></i></div><h3>No properties yet</h3><p>Add your first property to get started.</p><a href="<?= e(url('landlord/property-edit.php')) ?>" class="btn btn-brand btn-sm">Add property</a></div><?php else: foreach ($properties as $p): $unitCount = max(1, (int) $p['unit_count']); $pct = (int) round(((int) $p['occupied_count'] / $unitCount) * 100); ?>
          <a href="<?= e(url('landlord/property-view.php?id=' . (int) $p['id'])) ?>" class="d-block mb-3 text-decoration-none" style="color:inherit">
            <div class="d-flex align-items-center gap-3 mb-2"><img src="<?= e(property_image_url($p['image'])) ?>" alt="" style="width:52px;height:46px;object-fit:cover;border-radius:11px"><div class="flex-grow-1 min-w-0"><strong class="d-block text-truncate" style="font-size:.88rem;color:var(--navy)"><?= e($p['name']) ?></strong><small class="text-muted-ff"><?= e($p['city']) ?> · <?= (int) $p['unit_count'] ?> unit<?= (int) $p['unit_count'] === 1 ? '' : 's' ?> · <?= (int) $p['open_count'] ?> open</small></div><span class="role-pill"><?= $pct ?>%</span></div>
            <div class="progress-thin"><span style="width:<?= $pct ?>%"></span></div>
          </a>
        <?php endforeach; endif; ?>
      </div>
    </div>
  </div>
</div>

<div class="ff-card">
  <div class="ff-card-head"><div><h2>Latest portfolio activity</h2><p>Recent approvals, assignments and repair notes.</p></div></div>
  <div class="ff-card-body">
    <?php if (!$activity): ?><div class="empty-state empty-state-sm"><div class="empty-icon"><i class="bi bi-activity"></i></div><h3>No activity yet</h3><p>Workflow actions on your requests will appear here.</p></div><?php else: ?>
      <div class="row g-4">
        <?php foreach ($activity as $a): ?>
          <div class="col-md-6"><div class="d-flex gap-3"><span class="timeline-dot <?= e($a['type']) ?>"><i class="bi <?= $a['type'] === 'completion' ? 'bi-check2' : ($a['type'] === 'assignment' ? 'bi-person' : ($a['type'] === 'note' ? 'bi-chat-left-text' : 'bi-arrow-repeat')) ?>"></i></span><div><strong style="font-size:.84rem;color:var(--navy)"><a href="<?= e(url('request.php?id=' . (int) $a['request_id'])) ?>" style="color:inherit"><?= e($a['request_title']) ?></a></strong><p class="mb-1 text-muted-ff" style="font-size:.84rem"><?= e($a['message']) ?></p><small class="text-muted-ff" style="font-size:.72rem"><?= e(time_ago($a['created_at'])) ?></small></div></div></div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</div>
<?php include __DIR__ . '/../includes/app_footer.php'; ?>
