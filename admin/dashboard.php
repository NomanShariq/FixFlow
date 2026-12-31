<?php
require_once __DIR__ . '/../config/app.php';
$user = require_role('admin');
$userId = (int) $user['id'];

$roleRows = db()->query("SELECT role, COUNT(*) AS c, COALESCE(SUM(status = 'active'),0) AS active FROM users GROUP BY role")->fetchAll();
$roles = ['tenant' => 0, 'landlord' => 0, 'technician' => 0, 'admin' => 0];
$activeRoles = ['tenant' => 0, 'landlord' => 0, 'technician' => 0, 'admin' => 0];
foreach ($roleRows as $row) { $roles[$row['role']] = (int) $row['c']; $activeRoles[$row['role']] = (int) $row['active']; }
$totalUsers = array_sum($roles);
$totalActiveUsers = array_sum($activeRoles);

$platform = db()->query("SELECT
  (SELECT COUNT(*) FROM properties) AS properties,
  (SELECT COUNT(*) FROM property_units) AS units,
  (SELECT COUNT(*) FROM maintenance_requests) AS requests,
  (SELECT COUNT(*) FROM maintenance_requests WHERE status NOT IN ('completed','rejected')) AS active_requests,
  (SELECT COUNT(*) FROM maintenance_requests WHERE status = 'completed') AS completed_requests,
  (SELECT COUNT(*) FROM contact_messages WHERE status = 'new') AS new_messages")->fetch();

$months = [];
for ($i = 5; $i >= 0; $i--) { $dt = new DateTimeImmutable("first day of -{$i} month"); $months[$dt->format('Y-m')] = $dt->format('M'); }
$trend = array_fill_keys(array_keys($months), 0);
$tStmt = db()->prepare("SELECT DATE_FORMAT(created_at, '%Y-%m') AS ym, COUNT(*) AS c FROM maintenance_requests WHERE created_at >= ? GROUP BY ym");
$tStmt->execute([array_key_first($months) . '-01']);
foreach ($tStmt->fetchAll() as $row) { if (isset($trend[$row['ym']])) { $trend[$row['ym']] = (int) $row['c']; } }

$statusStmt = db()->query('SELECT status, COUNT(*) AS c FROM maintenance_requests GROUP BY status');
$statusCounts = [];
foreach ($statusStmt->fetchAll() as $row) { $statusCounts[$row['status']] = (int) $row['c']; }
$colorMap = ['submitted' => '#647383', 'under_review' => '#6f9e88', 'approved' => '#C6A66B', 'assigned' => '#3f6078', 'in_progress' => '#d9a85a', 'completed' => '#123D32', 'rejected' => '#B65E48'];
$statusLabels = []; $statusData = []; $statusColors = [];
foreach ($colorMap as $s => $col) { if (($statusCounts[$s] ?? 0) > 0) { $statusLabels[] = status_meta($s)['label']; $statusData[] = $statusCounts[$s]; $statusColors[] = $col; } }

$recentActivity = db()->query('SELECT al.*, u.full_name AS user_name, u.role AS user_role FROM activity_logs al LEFT JOIN users u ON u.id = al.user_id ORDER BY al.created_at DESC, al.id DESC LIMIT 7')->fetchAll();
$recentUsers = db()->query('SELECT id, full_name, email, role, status, created_at FROM users ORDER BY created_at DESC, id DESC LIMIT 5')->fetchAll();
$openRequests = db()->query("SELECT r.*, p.name AS property_name, tu.full_name AS tenant_name, c.name AS category_name, ta.technician_id FROM maintenance_requests r JOIN properties p ON p.id = r.property_id JOIN users tu ON tu.id = r.tenant_id LEFT JOIN maintenance_categories c ON c.id = r.category_id LEFT JOIN technician_assignments ta ON ta.request_id = r.id WHERE r.status NOT IN ('completed','rejected') ORDER BY FIELD(r.priority,'urgent','high','medium','low'), r.created_at DESC LIMIT 6")->fetchAll();

$completionRate = (int) $platform['requests'] > 0 ? (int) round(((int) $platform['completed_requests'] / (int) $platform['requests']) * 100) : 0;
$userMix = [
    'labels' => ['Landlords', 'Tenants', 'Technicians', 'Administrators'],
    'data' => [$roles['landlord'], $roles['tenant'], $roles['technician'], $roles['admin']],
    'colors' => ['#123D32', '#C6A66B', '#172A3A', '#B65E48'],
];
$chartPayload = [
    'months' => array_values($months),
    'trend' => array_values($trend),
    'statusLabels' => $statusLabels ?: ['No requests'],
    'statusData' => $statusData ?: [0],
    'statusColors' => $statusColors ?: ['#DCE8E1'],
    'userMix' => $userMix,
];

$pageTitle = 'Admin Dashboard · FixFlow';
$activePage = 'dashboard';
$topbarTitle = 'Platform Overview';
$useCharts = true;
$inlineScript = 'const D = ' . json_encode($chartPayload) . ';
const font = {family: "Manrope", size: 11};
const grid = {color: "rgba(214,207,193,.45)", drawBorder: false};
new Chart(document.getElementById("trendChart"), {type: "line", data: {labels: D.months, datasets: [{label: "Requests received", data: D.trend, borderColor: "#123D32", backgroundColor: "rgba(18,61,50,.08)", fill: true, tension: .38, borderWidth: 2.5, pointBackgroundColor: "#123D32", pointRadius: 4}]}, options: {maintainAspectRatio: false, responsive: true, plugins: {legend: {display: false}}, scales: {x: {grid: {display: false}, ticks: {font: font, color: "#748078"}}, y: {beginAtZero: true, grid: grid, ticks: {font: font, color: "#748078", precision: 0}}}}});
new Chart(document.getElementById("statusChart"), {type: "doughnut", data: {labels: D.statusLabels, datasets: [{data: D.statusData, backgroundColor: D.statusColors, borderWidth: 0, hoverOffset: 5}]}, options: {maintainAspectRatio: false, cutout: "68%", plugins: {legend: {position: "bottom", labels: {boxWidth: 9, boxHeight: 9, usePointStyle: true, pointStyle: "circle", font: font, padding: 13}}}}});
new Chart(document.getElementById("userChart"), {type: "doughnut", data: {labels: D.userMix.labels, datasets: [{data: D.userMix.data, backgroundColor: D.userMix.colors, borderWidth: 0, hoverOffset: 5}]}, options: {maintainAspectRatio: false, cutout: "68%", plugins: {legend: {position: "bottom", labels: {boxWidth: 9, boxHeight: 9, usePointStyle: true, pointStyle: "circle", font: font, padding: 13}}}}});';
include __DIR__ . '/../includes/app_header.php';
?>
<div class="welcome-banner">
  <div>
    <p class="eyebrow">Platform control</p>
    <h1>Good morning, <?= e(explode(' ', $user['full_name'])[0]) ?>.</h1>
    <p>FixFlow has <strong><?= $totalUsers ?></strong> accounts, <strong><?= (int) $platform['properties'] ?></strong> properties and <strong><?= (int) $platform['active_requests'] ?></strong> active maintenance requests. Everything is running normally.</p>
  </div>
  <div class="welcome-actions">
    <a href="<?= e(url('admin/users.php')) ?>" class="btn btn-gold"><i class="bi bi-people"></i> Manage users</a>
    <a href="<?= e(url('admin/requests.php')) ?>" class="btn btn-light-soft">All requests</a>
  </div>
</div>

<div class="stat-grid stat-grid-5">
  <div class="stat-card"><a class="stat-link" href="<?= e(url('admin/users.php')) ?>" aria-label="View all users"></a><div class="stat-card-top"><span class="stat-label">Total users</span><span class="stat-icon navy"><i class="bi bi-people"></i></span></div><div class="stat-value"><?= $totalUsers ?></div><div class="stat-meta up"><i class="bi bi-check2-circle"></i> <?= $totalActiveUsers ?> active accounts</div></div>
  <div class="stat-card"><a class="stat-link" href="<?= e(url('admin/users.php?role=landlord')) ?>" aria-label="View landlords"></a><div class="stat-card-top"><span class="stat-label">Landlords</span><span class="stat-icon"><i class="bi bi-buildings"></i></span></div><div class="stat-value"><?= $roles['landlord'] ?></div><div class="stat-meta"><?= $activeRoles['landlord'] ?> active</div></div>
  <div class="stat-card"><a class="stat-link" href="<?= e(url('admin/users.php?role=tenant')) ?>" aria-label="View tenants"></a><div class="stat-card-top"><span class="stat-label">Tenants</span><span class="stat-icon blue"><i class="bi bi-house-door"></i></span></div><div class="stat-value"><?= $roles['tenant'] ?></div><div class="stat-meta"><?= $activeRoles['tenant'] ?> active</div></div>
  <div class="stat-card"><a class="stat-link" href="<?= e(url('admin/users.php?role=technician')) ?>" aria-label="View technicians"></a><div class="stat-card-top"><span class="stat-label">Technicians</span><span class="stat-icon gold"><i class="bi bi-wrench-adjustable"></i></span></div><div class="stat-value"><?= $roles['technician'] ?></div><div class="stat-meta"><?= $activeRoles['technician'] ?> active</div></div>
  <div class="stat-card"><a class="stat-link" href="<?= e(url('admin/properties.php')) ?>" aria-label="View properties"></a><div class="stat-card-top"><span class="stat-label">Properties</span><span class="stat-icon terra"><i class="bi bi-building"></i></span></div><div class="stat-value"><?= (int) $platform['properties'] ?></div><div class="stat-meta"><?= (int) $platform['units'] ?> units configured</div></div>
</div>

<div class="stat-grid">
  <div class="stat-card"><a class="stat-link" href="<?= e(url('admin/requests.php')) ?>" aria-label="View all requests"></a><div class="stat-card-top"><span class="stat-label">Total requests</span><span class="stat-icon navy"><i class="bi bi-clipboard2-pulse"></i></span></div><div class="stat-value"><?= (int) $platform['requests'] ?></div><div class="stat-meta">Across every property</div></div>
  <div class="stat-card"><a class="stat-link" href="<?= e(url('admin/requests.php?status=in_progress')) ?>" aria-label="View active requests"></a><div class="stat-card-top"><span class="stat-label">Active requests</span><span class="stat-icon gold"><i class="bi bi-activity"></i></span></div><div class="stat-value"><?= (int) $platform['active_requests'] ?></div><div class="stat-meta warn"><i class="bi bi-clock"></i> Not yet completed or rejected</div></div>
  <div class="stat-card"><a class="stat-link" href="<?= e(url('admin/requests.php?status=completed')) ?>" aria-label="View completed requests"></a><div class="stat-card-top"><span class="stat-label">Completed requests</span><span class="stat-icon"><i class="bi bi-patch-check"></i></span></div><div class="stat-value"><?= (int) $platform['completed_requests'] ?></div><div class="stat-meta up"><i class="bi bi-check2-circle"></i> <?= $completionRate ?>% completion rate</div></div>
  <div class="stat-card"><a class="stat-link" href="<?= e(url('admin/inbox.php')) ?>" aria-label="Open contact inbox"></a><div class="stat-card-top"><span class="stat-label">New contact messages</span><span class="stat-icon terra"><i class="bi bi-envelope"></i></span></div><div class="stat-value"><?= (int) $platform['new_messages'] ?></div><div class="stat-meta <?= (int) $platform['new_messages'] > 0 ? 'warn' : '' ?>"><i class="bi bi-inbox"></i> From the public contact form</div></div>
</div>

<div class="dash-grid">
  <div class="ff-card">
    <div class="ff-card-head"><div><h2>Requests over the last 6 months</h2><p>New maintenance requests created across the whole platform.</p></div><a class="head-link" href="<?= e(url('admin/analytics.php')) ?>">Full analytics <i class="bi bi-arrow-right"></i></a></div>
    <div class="ff-card-body"><div class="chart-box chart-box-sm"><canvas id="trendChart" aria-label="Line chart of platform requests over six months" role="img"></canvas></div></div>
  </div>
  <div class="ff-card">
    <div class="ff-card-head"><div><h2>Requests by status</h2><p>Current workflow distribution.</p></div></div>
    <div class="ff-card-body"><div class="chart-box chart-box-sm"><canvas id="statusChart" aria-label="Doughnut chart of requests by status" role="img"></canvas></div></div>
  </div>
</div>

<div class="ff-card mb-4">
    <div class="ff-card-head"><div><h2>Requests needing attention</h2><p>Open requests, highest priority first.</p></div><a class="head-link" href="<?= e(url('admin/requests.php')) ?>">View all <i class="bi bi-arrow-right"></i></a></div>
    <div class="ff-card-body ff-card-body-flush">
      <?php if (!$openRequests): ?><div class="empty-state empty-state-sm"><div class="empty-icon"><i class="bi bi-check2-all"></i></div><h3>No open requests</h3><p>Every request on the platform is completed or rejected.</p></div><?php else: ?>
        <div class="table-wrap"><table class="ff-table"><thead><tr><th>Request</th><th>Property</th><th>Priority</th><th>Status</th><th>Technician</th><th></th></tr></thead><tbody>
          <?php foreach ($openRequests as $r): $sm = status_meta($r['status']); $pm = priority_meta($r['priority']); ?>
            <tr>
              <td><a class="cell-title" href="<?= e(url('request.php?id=' . (int) $r['id'])) ?>"><?= e($r['title']) ?></a><span class="cell-sub">#<?= (int) $r['id'] ?> · <?= e($r['tenant_name']) ?> · <?= e(time_ago($r['created_at'])) ?></span></td>
              <td><?= e($r['property_name']) ?></td>
              <td><span class="priority-pill <?= e($pm['class']) ?>"><?= e($pm['label']) ?></span></td>
              <td><span class="status-pill <?= e($sm['class']) ?>"><?= e($sm['label']) ?></span></td>
              <td><?= $r['technician_id'] ? '<span class="active-pill">Assigned</span>' : '<span class="active-pill inactive">Unassigned</span>' ?></td>
              <td class="text-end"><a href="<?= e(url('request.php?id=' . (int) $r['id'])) ?>" class="btn btn-soft btn-sm">View</a></td>
            </tr>
          <?php endforeach; ?>
        </tbody></table></div>
      <?php endif; ?>
    </div>
  </div>

<div class="dash-grid-even dash-grid">
    <div class="ff-card">
      <div class="ff-card-head"><div><h2>User mix</h2><p>Accounts by role.</p></div><a class="head-link" href="<?= e(url('admin/users.php')) ?>">Users <i class="bi bi-arrow-right"></i></a></div>
      <div class="ff-card-body"><div class="chart-box chart-box-sm"><canvas id="userChart" aria-label="Doughnut chart of users by role" role="img"></canvas></div></div>
    </div>
    <div class="ff-card">
      <div class="ff-card-head"><div><h2>Newest accounts</h2><p>Recently registered users.</p></div></div>
      <div class="ff-card-body pt-2">
        <?php foreach ($recentUsers as $u): ?>
          <div class="d-flex align-items-center gap-2 py-2 border-bottom" style="border-color:#f0ece4 !important">
            <span class="user-avatar"><?= e(initials($u['full_name'])) ?></span>
            <div class="flex-grow-1 min-w-0"><strong class="d-block text-truncate" style="font-size:.82rem;color:var(--navy)"><?= e($u['full_name']) ?></strong><small class="text-muted-ff d-block text-truncate" style="font-size:.72rem"><?= e($u['email']) ?></small></div>
            <span class="role-pill <?= e($u['role']) ?>"><?= e(role_label($u['role'])) ?></span>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
</div>

<div class="ff-card">
  <div class="ff-card-head"><div><h2>Platform activity</h2><p>The latest actions recorded by FixFlow.</p></div><a class="head-link" href="<?= e(url('admin/activity.php')) ?>">Activity log <i class="bi bi-arrow-right"></i></a></div>
  <div class="ff-card-body">
    <?php if (!$recentActivity): ?><div class="empty-state empty-state-sm"><div class="empty-icon"><i class="bi bi-activity"></i></div><h3>No activity recorded yet</h3><p>Actions across the platform will appear here.</p></div><?php else: ?>
      <div class="row g-4">
        <?php foreach ($recentActivity as $a): ?>
          <div class="col-md-6"><div class="d-flex gap-3"><span class="timeline-dot <?= $a['action'] === 'job.completed' || $a['action'] === 'request.approved' ? 'completion' : ($a['action'] === 'technician.assigned' ? 'assignment' : ($a['action'] === 'request.rejected' ? 'rejection' : 'status')) ?>"><i class="bi <?= str_starts_with($a['action'], 'auth.') ? 'bi-person' : (str_starts_with($a['action'], 'property') || str_starts_with($a['action'], 'unit') ? 'bi-buildings' : 'bi-activity') ?>"></i></span><div><strong style="font-size:.84rem;color:var(--navy)"><?= e($a['description']) ?></strong><p class="mb-1 text-muted-ff" style="font-size:.78rem"><?= e($a['user_name'] ?: 'FixFlow system') ?><?= $a['user_role'] ? ' · ' . e(role_label($a['user_role'])) : '' ?> · <span class="role-pill"><?= e($a['action']) ?></span></p><small class="text-muted-ff" style="font-size:.72rem"><?= e(format_date($a['created_at'], 'M j, Y · g:i A')) ?> · <?= e(time_ago($a['created_at'])) ?></small></div></div></div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</div>
<?php include __DIR__ . '/../includes/app_footer.php'; ?>
