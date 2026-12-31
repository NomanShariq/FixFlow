<?php
require_once __DIR__ . '/../config/app.php';
$user = require_role('technician');
$userId = (int) $user['id'];

$q = get_str('q');
$status = get_str('status');
$priority = get_str('priority');
$sort = get_str('sort', 'newest');
$statuses = ['assigned', 'accepted', 'in_progress', 'completed'];
$priorities = ['low', 'medium', 'high', 'urgent'];
if (!in_array($status, $statuses, true)) { $status = ''; }
if (!in_array($priority, $priorities, true)) { $priority = ''; }
if (!in_array($sort, ['newest', 'oldest', 'priority'], true)) { $sort = 'newest'; }
$page = current_page();
$perPage = 9;

$where = ['ta.technician_id = ?'];
$params = [$userId];
if ($q !== '') {
    $where[] = '(r.title LIKE ? OR r.description LIKE ? OR p.name LIKE ? OR tu.full_name LIKE ? OR CAST(r.id AS CHAR) = ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like, $like, $q);
}
if ($status !== '') { $where[] = 'ta.status = ?'; $params[] = $status; }
if ($priority !== '') { $where[] = 'r.priority = ?'; $params[] = $priority; }
$whereSql = implode(' AND ', $where);
$orderSql = $sort === 'oldest' ? 'ta.assigned_at ASC, r.id ASC' : ($sort === 'priority' ? "FIELD(r.priority, 'urgent','high','medium','low'), ta.assigned_at DESC" : 'r.created_at DESC, r.id DESC');

$baseFrom = 'FROM technician_assignments ta JOIN maintenance_requests r ON r.id = ta.request_id JOIN properties p ON p.id = r.property_id JOIN users tu ON tu.id = r.tenant_id LEFT JOIN property_units pu ON pu.id = r.unit_id LEFT JOIN maintenance_categories c ON c.id = r.category_id';
$count = db()->prepare("SELECT COUNT(*) $baseFrom WHERE $whereSql");
$count->execute($params);
$total = (int) $count->fetchColumn();
$totalPages = max(1, (int) ceil($total / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;
$stmt = db()->prepare("SELECT r.*, p.name AS property_name, p.address AS property_address, p.city AS property_city, p.image AS property_image, pu.unit_number, tu.full_name AS tenant_name, tu.phone AS tenant_phone, c.name AS category_name, c.icon AS category_icon, ta.status AS assignment_status, ta.assigned_at, ta.accepted_at, ta.started_at, ta.completed_at AS tech_completed_at, (SELECT COUNT(*) FROM request_attachments a WHERE a.request_id = r.id AND a.kind = 'after') AS after_count $baseFrom WHERE $whereSql ORDER BY $orderSql LIMIT $perPage OFFSET $offset");
$stmt->execute($params);
$jobs = $stmt->fetchAll();

$tabStmt = db()->prepare('SELECT ta.status, COUNT(*) AS c FROM technician_assignments ta WHERE ta.technician_id = ? GROUP BY ta.status');
$tabStmt->execute([$userId]);
$counts = ['all' => 0];
foreach ($tabStmt->fetchAll() as $row) { $counts[$row['status']] = (int) $row['c']; $counts['all'] += (int) $row['c']; }

$asgnMeta = [
    'assigned' => ['label' => 'Awaiting acceptance', 'class' => 'submitted', 'icon' => 'bi-hourglass-split'],
    'accepted' => ['label' => 'Accepted', 'class' => 'approved', 'icon' => 'bi-check2-circle'],
    'in_progress' => ['label' => 'In progress', 'class' => 'in-progress', 'icon' => 'bi-tools'],
    'completed' => ['label' => 'Completed', 'class' => 'completed', 'icon' => 'bi-patch-check'],
];

$pageTitle = 'My Jobs · FixFlow';
$activePage = 'jobs';
$topbarTitle = 'My Jobs';
include __DIR__ . '/../includes/app_header.php';
?>
<div class="page-head">
  <div><h1>My Jobs</h1><p>Every job assigned to you, with priority, location and progress. Open a job to accept it, add notes or upload evidence.</p></div>
  <div class="page-actions">
    <a href="<?= e(url('technician/dashboard.php')) ?>" class="btn btn-soft"><i class="bi bi-grid-1x2"></i> Overview</a>
  </div>
</div>

<div class="ff-card mb-4">
  <div class="d-flex flex-wrap gap-2 p-3 border-bottom" style="border-color:var(--border) !important;background:#fcfbf8;border-radius:18px 18px 0 0">
    <?php
    $tabs = ['' => 'All jobs'] + array_map(static fn($s) => $asgnMeta[$s]['label'], array_combine($statuses, $statuses));
    foreach ($tabs as $key => $label): $isActive = $status === $key; $countKey = $key === '' ? 'all' : $key; ?>
      <a href="<?= e(url('technician/jobs.php' . ($key !== '' ? '?status=' . $key : ''))) ?>" class="btn btn-sm <?= $isActive ? 'btn-brand' : 'btn-soft' ?>"><?= e($label) ?> <span class="ms-1 opacity-75"><?= (int) ($counts[$countKey] ?? 0) ?></span></a>
    <?php endforeach; ?>
  </div>
  <form method="get" action="<?= e(url('technician/jobs.php')) ?>" class="filter-bar" style="border-radius:0">
    <div class="filter-field filter-search"><label for="q">Search</label><input type="search" class="form-control" id="q" name="q" value="<?= e($q) ?>" placeholder="Job, property, tenant or number"></div>
    <div class="filter-field"><label for="status">Job status</label><select class="form-select" id="status" name="status"><option value="">All statuses</option><?php foreach ($statuses as $s): ?><option value="<?= e($s) ?>" <?= $status === $s ? 'selected' : '' ?>><?= e($asgnMeta[$s]['label']) ?></option><?php endforeach; ?></select></div>
    <div class="filter-field"><label for="priority">Priority</label><select class="form-select" id="priority" name="priority"><option value="">All priorities</option><?php foreach ($priorities as $pr): ?><option value="<?= e($pr) ?>" <?= $priority === $pr ? 'selected' : '' ?>><?= e(ucfirst($pr)) ?></option><?php endforeach; ?></select></div>
    <div class="filter-field"><label for="sort">Sort</label><select class="form-select" id="sort" name="sort"><option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest first</option><option value="oldest" <?= $sort === 'oldest' ? 'selected' : '' ?>>Oldest first</option><option value="priority" <?= $sort === 'priority' ? 'selected' : '' ?>>Priority</option></select></div>
    <div class="filter-actions"><button type="submit" class="btn btn-brand btn-sm"><i class="bi bi-funnel"></i> Apply</button><a href="<?= e(url('technician/jobs.php')) ?>" class="btn btn-soft btn-sm">Reset</a></div>
  </form>
</div>

<?php if (!$jobs): ?>
  <div class="ff-card"><div class="empty-state"><div class="empty-icon"><i class="bi bi-wrench-adjustable"></i></div><h3>No jobs match your filters</h3><p><?= $status !== '' || $q !== '' || $priority !== '' ? 'Try another search or reset the filters.' : 'A landlord has not assigned any jobs to your account yet. You will get a notification when a job is assigned.' ?></p><a href="<?= e(url('technician/jobs.php')) ?>" class="btn btn-soft btn-sm">Reset filters</a></div></div>
<?php else: ?>
  <div class="result-count px-0 pt-0 pb-3">Showing <?= (int) $offset + 1 ?>–<?= (int) $offset + count($jobs) ?> of <?= $total ?> job<?= $total === 1 ? '' : 's' ?></div>
  <div class="dash-grid-3 dash-grid" style="margin-bottom:18px">
    <?php foreach ($jobs as $j): $pm = priority_meta($j['priority']); $am = $asgnMeta[$j['assignment_status']] ?? ['label' => ucfirst($j['assignment_status']), 'class' => 'submitted', 'icon' => 'bi-circle']; ?>
      <div class="ff-card" style="overflow:hidden;display:flex;flex-direction:column">
        <div style="height:118px;position:relative;background:var(--sage)">
          <img src="<?= e(property_image_url($j['property_image'])) ?>" alt="<?= e($j['property_name']) ?>" style="width:100%;height:100%;object-fit:cover" loading="lazy">
          <span class="priority-pill <?= e($pm['class']) ?>" style="position:absolute;top:12px;left:12px;box-shadow:0 4px 10px rgba(0,0,0,.12)"><?= e($pm['label']) ?> priority</span>
          <span class="status-pill <?= e($am['class']) ?>" style="position:absolute;top:12px;right:12px;box-shadow:0 4px 10px rgba(0,0,0,.12)"><i class="bi <?= e($am['icon']) ?>"></i> <?= e($am['label']) ?></span>
        </div>
        <div class="p-3 d-flex flex-column flex-grow-1">
          <div class="d-flex align-items-center gap-2 mb-1"><span class="role-pill"><i class="bi <?= e($j['category_icon'] ?: 'bi-tools') ?> me-1"></i><?= e($j['category_name'] ?: 'Uncategorised') ?></span><span class="text-muted-ff" style="font-size:.7rem;font-weight:700">#<?= (int) $j['id'] ?></span></div>
          <a href="<?= e(url('request.php?id=' . (int) $j['id'])) ?>" class="d-block mb-2" style="font-size:1rem;font-weight:800;color:var(--navy);letter-spacing:-.015em;line-height:1.35;text-decoration:none"><?= e($j['title']) ?></a>
          <p class="text-muted-ff mb-3" style="font-size:.8rem;line-height:1.6;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden"><?= e($j['description']) ?></p>
          <div class="d-grid gap-1 mb-3" style="font-size:.78rem;color:#53615b">
            <span><i class="bi bi-geo-alt text-gold me-2"></i><?= e($j['property_name']) ?><?= $j['unit_number'] ? ', Unit ' . e($j['unit_number']) : '' ?></span>
            <span><i class="bi bi-building text-gold me-2"></i><?= e($j['property_city']) ?></span>
            <span><i class="bi bi-person text-gold me-2"></i><?= e($j['tenant_name']) ?><?= $j['tenant_phone'] ? ' · ' . e($j['tenant_phone']) : '' ?></span>
            <span><i class="bi bi-calendar3 text-gold me-2"></i>Assigned <?= e(format_date($j['assigned_at'], 'M j, Y')) ?></span>
          </div>
          <div class="mt-auto d-flex gap-2">
            <a href="<?= e(url('request.php?id=' . (int) $j['id'])) ?>" class="btn btn-brand btn-sm flex-grow-1"><?= $j['assignment_status'] === 'assigned' ? 'Review &amp; accept' : ($j['assignment_status'] === 'in_progress' ? 'Update job' : 'Open job') ?> <i class="bi bi-arrow-right ms-1"></i></a>
            <a href="<?= e(url('messages.php?request=' . (int) $j['id'])) ?>" class="btn btn-soft btn-sm" aria-label="Message about this job" title="Messages"><i class="bi bi-chat-dots"></i></a>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
  <?php if ($totalPages > 1): ?>
    <div class="ff-card"><div class="ff-pagination" style="border-top:0">
      <small>Page <?= $page ?> of <?= $totalPages ?></small>
      <nav aria-label="Job pages"><ul class="pagination">
        <li class="page-item<?= $page <= 1 ? ' disabled' : '' ?>"><a class="page-link" href="?<?= e(query_with(['page' => max(1, $page - 1)])) ?>" aria-label="Previous"><i class="bi bi-chevron-left"></i></a></li>
        <?php foreach (page_range($page, $totalPages) as $p): ?><li class="page-item<?= $p === $page ? ' active' : '' ?>"><a class="page-link" href="?<?= e(query_with(['page' => $p])) ?>"><?= $p ?></a></li><?php endforeach; ?>
        <li class="page-item<?= $page >= $totalPages ? ' disabled' : '' ?>"><a class="page-link" href="?<?= e(query_with(['page' => min($totalPages, $page + 1)])) ?>" aria-label="Next"><i class="bi bi-chevron-right"></i></a></li>
      </ul></nav>
    </div></div>
  <?php endif; ?>
<?php endif; ?>
<?php include __DIR__ . '/../includes/app_footer.php'; ?>
