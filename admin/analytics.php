<?php
require_once __DIR__ . '/../config/app.php';
$user = require_role('admin');

$months = [];
for ($i = 5; $i >= 0; $i--) { $dt = new DateTimeImmutable("first day of -{$i} month"); $months[$dt->format('Y-m')] = $dt->format('M'); }
$monthKeys = array_keys($months);
$startMonth = $monthKeys[0] . '-01';

$reqTrend = array_fill_keys($monthKeys, 0);
$stmt = db()->prepare("SELECT DATE_FORMAT(created_at, '%Y-%m') AS ym, COUNT(*) AS c FROM maintenance_requests WHERE created_at >= ? GROUP BY ym");
$stmt->execute([$startMonth]);
foreach ($stmt->fetchAll() as $row) { if (isset($reqTrend[$row['ym']])) { $reqTrend[$row['ym']] = (int) $row['c']; } }

$expTrend = array_fill_keys($monthKeys, 0.0);
$stmt = db()->prepare("SELECT DATE_FORMAT(expense_date, '%Y-%m') AS ym, SUM(amount) AS total FROM maintenance_expenses WHERE expense_date >= ? GROUP BY ym");
$stmt->execute([$startMonth]);
foreach ($stmt->fetchAll() as $row) { if (isset($expTrend[$row['ym']])) { $expTrend[$row['ym']] = (float) $row['total']; } }

$statusCounts = [];
foreach (db()->query('SELECT status, COUNT(*) AS c FROM maintenance_requests GROUP BY status')->fetchAll() as $row) { $statusCounts[$row['status']] = (int) $row['c']; }
$colorMap = ['submitted' => '#647383', 'under_review' => '#6f9e88', 'approved' => '#C6A66B', 'assigned' => '#3f6078', 'in_progress' => '#d9a85a', 'completed' => '#123D32', 'rejected' => '#B65E48'];
$statusLabels = []; $statusData = []; $statusColors = [];
foreach ($colorMap as $s => $col) { if (($statusCounts[$s] ?? 0) > 0) { $statusLabels[] = status_meta($s)['label']; $statusData[] = $statusCounts[$s]; $statusColors[] = $col; } }

$catRows = db()->query("SELECT COALESCE(c.name, 'Uncategorised') AS name, COUNT(r.id) AS c FROM maintenance_requests r LEFT JOIN maintenance_categories c ON c.id = r.category_id GROUP BY c.id, c.name ORDER BY c DESC")->fetchAll();
$roleRows = db()->query("SELECT role, COUNT(*) AS c FROM users GROUP BY role")->fetchAll();
$roleCounts = ['landlord' => 0, 'tenant' => 0, 'technician' => 0, 'admin' => 0];
foreach ($roleRows as $row) { $roleCounts[$row['role']] = (int) $row['c']; }

$props = db()->query("SELECT p.id, p.name, p.city, lu.full_name AS landlord_name, (SELECT COUNT(*) FROM maintenance_requests r WHERE r.property_id = p.id) AS total_requests, (SELECT COUNT(*) FROM maintenance_requests r WHERE r.property_id = p.id AND r.status = 'completed') AS completed_requests, (SELECT COALESCE(SUM(e.amount),0) FROM maintenance_expenses e WHERE e.property_id = p.id) AS spend FROM properties p JOIN users lu ON lu.id = p.landlord_id ORDER BY total_requests DESC, p.name LIMIT 8")->fetchAll();

$stats = db()->query("SELECT (SELECT COUNT(*) FROM maintenance_requests) AS total, (SELECT COUNT(*) FROM maintenance_requests WHERE status = 'completed') AS completed, (SELECT COALESCE(AVG(CASE WHEN status = 'completed' AND completed_at IS NOT NULL THEN TIMESTAMPDIFF(HOUR, created_at, completed_at) / 24 END),0) FROM maintenance_requests) AS avg_days, (SELECT COALESCE(SUM(amount),0) FROM maintenance_expenses) AS spend, (SELECT COUNT(*) FROM users WHERE status = 'active') AS active_users, (SELECT COUNT(*) FROM users WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)) AS new_users")->fetch();
$completionRate = (int) $stats['total'] > 0 ? (int) round(((int) $stats['completed'] / (int) $stats['total']) * 100) : 0;

$chart = [
    'months' => array_values($months),
    'requests' => array_values($reqTrend),
    'expenses' => array_values(array_map(static fn($v) => round($v, 2), $expTrend)),
    'statusLabels' => $statusLabels ?: ['No requests yet'],
    'statusData' => $statusData ?: [1],
    'statusColors' => $statusColors ?: ['#DCE8E1'],
    'catLabels' => array_map(static fn($c) => $c['name'], $catRows) ?: ['No requests yet'],
    'catData' => array_map(static fn($c) => (int) $c['c'], $catRows) ?: [0],
    'roleLabels' => ['Landlords', 'Tenants', 'Technicians', 'Administrators'],
    'roleData' => [$roleCounts['landlord'], $roleCounts['tenant'], $roleCounts['technician'], $roleCounts['admin']],
    'roleColors' => ['#123D32', '#C6A66B', '#172A3A', '#B65E48'],
    'propLabels' => array_map(static fn($p) => $p['name'], $props) ?: ['No properties'],
    'propTotal' => array_map(static fn($p) => (int) $p['total_requests'], $props) ?: [0],
    'propCompleted' => array_map(static fn($p) => (int) $p['completed_requests'], $props) ?: [0],
    'currency' => setting('currency_symbol', '$'),
];

$pageTitle = 'Platform Analytics · FixFlow';
$activePage = 'analytics';
$topbarTitle = 'Analytics';
$useCharts = true;
$inlineScript = 'const A = ' . json_encode($chart) . ';
const font = {family: "Manrope", size: 11};
const grid = {color: "rgba(214,207,193,.45)", drawBorder: false};
const moneyTick = (v) => A.currency + Number(v).toLocaleString();
const legend = {labels: {boxWidth: 9, boxHeight: 9, usePointStyle: true, pointStyle: "circle", font: font, padding: 13}};
new Chart(document.getElementById("trendChart"), {type: "line", data: {labels: A.months, datasets: [{label: "Requests received", data: A.requests, borderColor: "#123D32", backgroundColor: "rgba(18,61,50,.08)", fill: true, tension: .38, borderWidth: 2.5, pointBackgroundColor: "#123D32", pointRadius: 4, yAxisID: "y"}, {label: "Maintenance spend (all landlords)", data: A.expenses, borderColor: "#C6A66B", backgroundColor: "rgba(198,166,107,.08)", fill: false, tension: .38, borderWidth: 2.5, borderDash: [5, 5], pointBackgroundColor: "#C6A66B", pointRadius: 4, yAxisID: "y1"}]}, options: {maintainAspectRatio: false, responsive: true, interaction: {mode: "index", intersect: false}, plugins: {legend: legend}, scales: {x: {grid: {display: false}, ticks: {font: font, color: "#748078"}}, y: {beginAtZero: true, grid: grid, ticks: {font: font, color: "#748078", precision: 0}, title: {display: true, text: "Requests", font: font, color: "#748078"}}, y1: {beginAtZero: true, position: "right", grid: {drawOnChartArea: false}, ticks: {font: font, color: "#748078", callback: moneyTick}, title: {display: true, text: "Spend", font: font, color: "#748078"}}}}});
new Chart(document.getElementById("statusChart"), {type: "doughnut", data: {labels: A.statusLabels, datasets: [{data: A.statusData, backgroundColor: A.statusColors, borderWidth: 0, hoverOffset: 5}]}, options: {maintainAspectRatio: false, cutout: "68%", plugins: {legend: Object.assign({position: "bottom"}, legend)}}});
new Chart(document.getElementById("categoryChart"), {type: "bar", data: {labels: A.catLabels, datasets: [{label: "Requests", data: A.catData, backgroundColor: ["#123D32", "#C6A66B", "#172A3A", "#8fb6a6", "#B65E48", "#6f9e88", "#d9a85a", "#647383"], borderRadius: 7, maxBarThickness: 26}]}, options: {indexAxis: "y", maintainAspectRatio: false, plugins: {legend: {display: false}}, scales: {x: {beginAtZero: true, grid: grid, ticks: {font: font, color: "#748078", precision: 0}}, y: {grid: {display: false}, ticks: {font: font, color: "#748078"}}}}});
new Chart(document.getElementById("roleChart"), {type: "doughnut", data: {labels: A.roleLabels, datasets: [{data: A.roleData, backgroundColor: A.roleColors, borderWidth: 0, hoverOffset: 5}]}, options: {maintainAspectRatio: false, cutout: "68%", plugins: {legend: Object.assign({position: "bottom"}, legend)}}});
new Chart(document.getElementById("expenseChart"), {type: "bar", data: {labels: A.months, datasets: [{label: "Spend", data: A.expenses, backgroundColor: "#C6A66B", hoverBackgroundColor: "#b08f54", borderRadius: 7, maxBarThickness: 34}]}, options: {maintainAspectRatio: false, plugins: {legend: {display: false}}, scales: {x: {grid: {display: false}, ticks: {font: font, color: "#748078"}}, y: {beginAtZero: true, grid: grid, ticks: {font: font, color: "#748078", callback: moneyTick}}}}});
new Chart(document.getElementById("propertyChart"), {type: "bar", data: {labels: A.propLabels, datasets: [{label: "All requests", data: A.propTotal, backgroundColor: "#DCE8E1", hoverBackgroundColor: "#bfd6ca", borderRadius: 7, maxBarThickness: 30}, {label: "Completed", data: A.propCompleted, backgroundColor: "#123D32", hoverBackgroundColor: "#0d2f27", borderRadius: 7, maxBarThickness: 30}]}, options: {maintainAspectRatio: false, plugins: {legend: Object.assign({position: "bottom"}, legend)}, scales: {x: {grid: {display: false}, ticks: {font: font, color: "#748078"}}, y: {beginAtZero: true, grid: grid, ticks: {font: font, color: "#748078", precision: 0}}}}});';
include __DIR__ . '/../includes/app_header.php';
?>
<div class="page-head">
  <div><h1>Platform Analytics</h1><p>Live, database-driven insight into users, requests and maintenance spending across FixFlow.</p></div>
  <div class="page-actions">
    <a href="<?= e(url('admin/requests.php')) ?>" class="btn btn-soft"><i class="bi bi-clipboard2-pulse"></i> View requests</a>
    <a href="<?= e(url('admin/properties.php')) ?>" class="btn btn-soft"><i class="bi bi-buildings"></i> View properties</a>
  </div>
</div>

<div class="stat-grid stat-grid-5">
  <div class="stat-card"><div class="stat-card-top"><span class="stat-label">Total requests</span><span class="stat-icon navy"><i class="bi bi-clipboard2-pulse"></i></span></div><div class="stat-value"><?= (int) $stats['total'] ?></div><div class="stat-meta">All time</div></div>
  <div class="stat-card"><div class="stat-card-top"><span class="stat-label">Completion rate</span><span class="stat-icon"><i class="bi bi-patch-check"></i></span></div><div class="stat-value"><?= $completionRate ?>%</div><div class="stat-meta up"><?= (int) $stats['completed'] ?> completed</div></div>
  <div class="stat-card"><div class="stat-card-top"><span class="stat-label">Avg. resolution time</span><span class="stat-icon gold"><i class="bi bi-stopwatch"></i></span></div><div class="stat-value"><?= number_format((float) $stats['avg_days'], 1) ?><span style="font-size:.9rem;font-weight:700">d</span></div><div class="stat-meta">Report to completion</div></div>
  <div class="stat-card"><div class="stat-card-top"><span class="stat-label">Active users</span><span class="stat-icon blue"><i class="bi bi-people"></i></span></div><div class="stat-value"><?= (int) $stats['active_users'] ?></div><div class="stat-meta">+<?= (int) $stats['new_users'] ?> joined in 30 days</div></div>
  <div class="stat-card"><div class="stat-card-top"><span class="stat-label">Maintenance spend</span><span class="stat-icon terra"><i class="bi bi-cash-stack"></i></span></div><div class="stat-value" style="font-size:1.45rem"><?= e(money($stats['spend'])) ?></div><div class="stat-meta">Recorded by landlords</div></div>
</div>

<div class="ff-card mb-4">
  <div class="ff-card-head"><div><h2>Requests and spending · last 6 months</h2><p>Platform-wide request volume compared with recorded maintenance costs.</p></div></div>
  <div class="ff-card-body"><div class="chart-box"><canvas id="trendChart" aria-label="Line chart of platform requests and spending over six months" role="img"></canvas></div></div>
</div>

<div class="dash-grid-even dash-grid">
  <div class="ff-card"><div class="ff-card-head"><div><h2>Requests by status</h2><p>Current workflow distribution.</p></div></div><div class="ff-card-body"><div class="chart-box chart-box-sm"><canvas id="statusChart" aria-label="Doughnut chart of requests by status" role="img"></canvas></div></div></div>
  <div class="ff-card"><div class="ff-card-head"><div><h2>Users by role</h2><p>Account mix across the platform.</p></div></div><div class="ff-card-body"><div class="chart-box chart-box-sm"><canvas id="roleChart" aria-label="Doughnut chart of users by role" role="img"></canvas></div></div></div>
</div>

<div class="dash-grid-even dash-grid">
  <div class="ff-card"><div class="ff-card-head"><div><h2>Requests by category</h2><p>Which maintenance issues are most common.</p></div></div><div class="ff-card-body"><div class="chart-box chart-box-sm"><canvas id="categoryChart" aria-label="Bar chart of requests by category" role="img"></canvas></div></div></div>
  <div class="ff-card"><div class="ff-card-head"><div><h2>Monthly maintenance expenses</h2><p>All landlords, last six months.</p></div></div><div class="ff-card-body"><div class="chart-box chart-box-sm"><canvas id="expenseChart" aria-label="Bar chart of monthly maintenance expenses" role="img"></canvas></div></div></div>
</div>

<div class="ff-card mb-4">
  <div class="ff-card-head"><div><h2>Property comparison</h2><p>Total requests versus completed requests for the busiest properties.</p></div></div>
  <div class="ff-card-body"><div class="chart-box chart-box-sm"><canvas id="propertyChart" aria-label="Bar chart comparing requests across properties" role="img"></canvas></div></div>
</div>

<div class="ff-card">
  <div class="ff-card-head"><div><h2>Property performance</h2><p>Request volume, completion and spending for the busiest properties.</p></div></div>
  <div class="ff-card-body ff-card-body-flush">
    <div class="table-wrap"><table class="ff-table"><thead><tr><th>Property</th><th>Landlord</th><th>Total requests</th><th>Completed</th><th>Completion rate</th><th>Maintenance spend</th><th></th></tr></thead><tbody>
      <?php foreach ($props as $p): $rate = (int) $p['total_requests'] > 0 ? (int) round(((int) $p['completed_requests'] / (int) $p['total_requests']) * 100) : 0; ?>
        <tr><td><span class="cell-title"><?= e($p['name']) ?></span><span class="cell-sub"><?= e($p['city']) ?></span></td><td><?= e($p['landlord_name']) ?></td><td><?= (int) $p['total_requests'] ?></td><td><?= (int) $p['completed_requests'] ?></td><td style="min-width:130px"><div class="d-flex align-items-center gap-2"><div class="progress-thin flex-grow-1"><span style="width:<?= $rate ?>%"></span></div><small class="fw-bold"><?= $rate ?>%</small></div></td><td class="cell-strong"><?= e(money($p['spend'])) ?></td><td class="text-end"><a href="<?= e(url('admin/requests.php?property=' . (int) $p['id'])) ?>" class="btn btn-soft btn-sm">Requests</a></td></tr>
      <?php endforeach; ?>
    </tbody></table></div>
  </div>
</div>
<?php include __DIR__ . '/../includes/app_footer.php'; ?>
