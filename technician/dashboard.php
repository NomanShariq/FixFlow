<?php
require_once __DIR__ . '/../config/app.php';
$user = require_role('technician');
$userId = (int) $user['id'];

$stmt = db()->prepare("SELECT COUNT(*) AS total, COALESCE(SUM(ta.status = 'assigned'),0) AS awaiting, COALESCE(SUM(ta.status = 'accepted'),0) AS accepted, COALESCE(SUM(ta.status = 'in_progress'),0) AS in_progress, COALESCE(SUM(ta.status = 'completed'),0) AS completed FROM technician_assignments ta WHERE ta.technician_id = ?");
$stmt->execute([$userId]);
$stats = $stmt->fetch();
$openJobs = (int) $stats['awaiting'] + (int) $stats['accepted'] + (int) $stats['in_progress'];

$stmt = db()->prepare("SELECT COUNT(*) FROM technician_assignments ta JOIN maintenance_requests r ON r.id = ta.request_id WHERE ta.technician_id = ? AND ta.status IN ('assigned','accepted','in_progress') AND r.priority = 'urgent'");
$stmt->execute([$userId]);
$urgentCount = (int) $stmt->fetchColumn();

$stmt = db()->prepare("SELECT r.*, p.name AS property_name, p.address AS property_address, p.city AS property_city, p.image AS property_image, pu.unit_number, tu.full_name AS tenant_name, tu.phone AS tenant_phone, c.name AS category_name, c.icon AS category_icon, ta.status AS assignment_status, ta.assigned_at, ta.accepted_at, ta.started_at, ta.completed_at AS tech_completed_at, (SELECT COUNT(*) FROM request_attachments a WHERE a.request_id = r.id AND a.kind = 'after') AS after_count FROM technician_assignments ta JOIN maintenance_requests r ON r.id = ta.request_id JOIN properties p ON p.id = r.property_id JOIN users tu ON tu.id = r.tenant_id LEFT JOIN property_units pu ON pu.id = r.unit_id LEFT JOIN maintenance_categories c ON c.id = r.category_id WHERE ta.technician_id = ? AND ta.status IN ('assigned','accepted','in_progress') ORDER BY FIELD(r.priority, 'urgent','high','medium','low'), ta.assigned_at ASC LIMIT 6");
$stmt->execute([$userId]);
$activeJobs = $stmt->fetchAll();

$stmt = db()->prepare("SELECT r.*, p.name AS property_name, pu.unit_number, c.name AS category_name, c.icon AS category_icon, ta.status AS assignment_status, ta.completed_at AS tech_completed_at FROM technician_assignments ta JOIN maintenance_requests r ON r.id = ta.request_id JOIN properties p ON p.id = r.property_id LEFT JOIN property_units pu ON pu.id = r.unit_id LEFT JOIN maintenance_categories c ON c.id = r.category_id WHERE ta.technician_id = ? AND ta.status = 'completed' ORDER BY ta.completed_at DESC, r.id DESC LIMIT 5");
$stmt->execute([$userId]);
$completedJobs = $stmt->fetchAll();

// Average time from assignment acceptance to completion, for this technician.
$stmt = db()->prepare("SELECT COALESCE(AVG(CASE WHEN ta.completed_at IS NOT NULL AND ta.started_at IS NOT NULL THEN TIMESTAMPDIFF(HOUR, ta.started_at, ta.completed_at) END), 0) FROM technician_assignments ta WHERE ta.technician_id = ? AND ta.status = 'completed'");
$stmt->execute([$userId]);
$avgHours = (float) $stmt->fetchColumn();

$stmt = db()->prepare("SELECT mu.*, r.title AS request_title, r.id AS request_id FROM maintenance_updates mu JOIN maintenance_requests r ON r.id = mu.request_id JOIN technician_assignments ta ON ta.request_id = r.id WHERE ta.technician_id = ? ORDER BY mu.created_at DESC, mu.id DESC LIMIT 6");
$stmt->execute([$userId]);
$activity = $stmt->fetchAll();

$pageTitle = 'Technician Dashboard · FixFlow';
$activePage = 'dashboard';
$topbarTitle = 'Overview';
include __DIR__ . '/../includes/app_header.php';
?>
<div class="welcome-banner">
  <div>
    <p class="eyebrow">Technician workspace</p>
    <h1>Ready for today, <?= e(explode(' ', $user['full_name'])[0]) ?>?</h1>
    <p>You have <strong><?= $openJobs ?></strong> open job<?= $openJobs === 1 ? '' : 's' ?><?= $urgentCount > 0 ? ', including <strong>' . $urgentCount . '</strong> urgent' : '' ?>. Accept new jobs, update progress and upload before-and-after evidence.</p>
  </div>
  <div class="welcome-actions">
    <a href="<?= e(url('technician/jobs.php')) ?>" class="btn btn-gold"><i class="bi bi-wrench-adjustable"></i> My jobs</a>
    <a href="<?= e(url('technician/jobs.php?status=assigned')) ?>" class="btn btn-light-soft">Awaiting acceptance</a>
  </div>
</div>

<div class="stat-grid">
  <div class="stat-card"><a class="stat-link" href="<?= e(url('technician/jobs.php')) ?>" aria-label="View open jobs"></a><div class="stat-card-top"><span class="stat-label">Open jobs</span><span class="stat-icon navy"><i class="bi bi-wrench-adjustable"></i></span></div><div class="stat-value"><?= $openJobs ?></div><div class="stat-meta">Assigned, accepted or in progress</div></div>
  <div class="stat-card"><a class="stat-link" href="<?= e(url('technician/jobs.php?status=assigned')) ?>" aria-label="View jobs awaiting acceptance"></a><div class="stat-card-top"><span class="stat-label">Awaiting acceptance</span><span class="stat-icon gold"><i class="bi bi-hourglass-split"></i></span></div><div class="stat-value"><?= (int) $stats['awaiting'] ?></div><div class="stat-meta warn"><i class="bi bi-bell"></i> Accept these jobs first</div></div>
  <div class="stat-card"><a class="stat-link" href="<?= e(url('technician/jobs.php?status=in_progress')) ?>" aria-label="View jobs in progress"></a><div class="stat-card-top"><span class="stat-label">In progress</span><span class="stat-icon blue"><i class="bi bi-tools"></i></span></div><div class="stat-value"><?= (int) $stats['in_progress'] ?></div><div class="stat-meta"><i class="bi bi-camera"></i> Upload after photos to finish</div></div>
  <div class="stat-card"><a class="stat-link" href="<?= e(url('technician/jobs.php?status=completed')) ?>" aria-label="View completed jobs"></a><div class="stat-card-top"><span class="stat-label">Completed jobs</span><span class="stat-icon"><i class="bi bi-patch-check"></i></span></div><div class="stat-value"><?= (int) $stats['completed'] ?></div><div class="stat-meta up"><i class="bi bi-check2-circle"></i> Avg. <?= number_format($avgHours, 1) ?> h on site</div></div>
</div>

<div class="dash-grid">
  <div class="ff-card">
    <div class="ff-card-head"><div><h2>Your active jobs</h2><p>Urgent and high-priority jobs appear first.</p></div><a class="head-link" href="<?= e(url('technician/jobs.php')) ?>">View all <i class="bi bi-arrow-right"></i></a></div>
    <div class="ff-card-body">
      <?php if (!$activeJobs): ?>
        <div class="empty-state"><div class="empty-icon"><i class="bi bi-clipboard2-check"></i></div><h3>No open jobs right now</h3><p>When a landlord assigns you a repair, it will appear here with its priority, location and tenant contact details.</p><a href="<?= e(url('technician/jobs.php')) ?>" class="btn btn-soft btn-sm">View job history</a></div>
      <?php else: ?>
        <div class="d-grid gap-3">
          <?php foreach ($activeJobs as $j): $pm = priority_meta($j['priority']); $asgn = $j['assignment_status']; $asgnLabel = ['assigned' => 'Awaiting acceptance', 'accepted' => 'Accepted', 'in_progress' => 'In progress'][$asgn] ?? ucfirst($asgn); $asgnClass = ['assigned' => 'submitted', 'accepted' => 'approved', 'in_progress' => 'in-progress'][$asgn] ?? 'submitted'; ?>
            <a class="d-block text-decoration-none" style="color:inherit" href="<?= e(url('request.php?id=' . (int) $j['id'])) ?>">
              <div class="d-flex gap-3 align-items-start p-3 rounded-4 border" style="border-color:var(--border) !important;background:#fcfbf8;transition:border-color .18s ease">
                <img src="<?= e(property_image_url($j['property_image'])) ?>" alt="" style="width:64px;height:64px;object-fit:cover;border-radius:13px;flex:0 0 auto">
                <div class="flex-grow-1 min-w-0">
                  <div class="d-flex flex-wrap align-items-center gap-2 mb-1"><span class="priority-pill <?= e($pm['class']) ?>"><?= e($pm['label']) ?></span><span class="status-pill <?= e($asgnClass) ?>"><?= e($asgnLabel) ?></span><span class="role-pill"><i class="bi <?= e($j['category_icon'] ?: 'bi-tools') ?> me-1"></i><?= e($j['category_name'] ?: 'Uncategorised') ?></span></div>
                  <strong class="d-block" style="font-size:.92rem;color:var(--navy)"><?= e($j['title']) ?></strong>
                  <small class="text-muted-ff d-block"><?= e($j['property_name']) ?><?= $j['unit_number'] ? ', Unit ' . e($j['unit_number']) : '' ?> · <?= e($j['property_city']) ?></small>
                  <small class="text-muted-ff d-block mt-1"><i class="bi bi-person me-1"></i><?= e($j['tenant_name']) ?><?= $j['tenant_phone'] ? ' · ' . e($j['tenant_phone']) : '' ?> · Job #<?= (int) $j['id'] ?></small>
                </div>
                <span class="btn btn-soft btn-sm flex-shrink-0" style="pointer-events:none"><?= $asgn === 'assigned' ? 'Review' : 'Open' ?> <i class="bi bi-arrow-right ms-1"></i></span>
              </div>
            </a>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <div class="stack">
    <div class="ff-card">
      <div class="ff-card-head"><div><h2>How a job moves</h2><p>Follow these steps from assignment to completion.</p></div></div>
      <div class="ff-card-body">
        <ol class="timeline">
          <li class="timeline-item"><span class="timeline-dot assignment"><i class="bi bi-person-check"></i></span><div class="timeline-body"><strong>Accept the job</strong><p>Open the job and accept it so the landlord and tenant know you are on it.</p></div></li>
          <li class="timeline-item"><span class="timeline-dot status"><i class="bi bi-tools"></i></span><div class="timeline-body"><strong>Start the repair</strong><p>Mark the repair as in progress when you arrive on site.</p></div></li>
          <li class="timeline-item"><span class="timeline-dot note"><i class="bi bi-camera"></i></span><div class="timeline-body"><strong>Add notes and photos</strong><p>Upload before and after photos and keep everyone informed.</p></div></li>
          <li class="timeline-item"><span class="timeline-dot completion"><i class="bi bi-patch-check"></i></span><div class="timeline-body"><strong>Mark work completed</strong><p>At least one after photo is required before the job can be closed.</p></div></li>
        </ol>
      </div>
    </div>
    <div class="info-strip mb-0"><i class="bi bi-shield-lock"></i><span>You can only see jobs assigned to you. Tenant contact details are shared for authorized repair visits only.</span></div>
  </div>
</div>

<div class="dash-grid-even dash-grid">
  <div class="ff-card">
    <div class="ff-card-head"><div><h2>Recently completed</h2><p>Your latest finished jobs and evidence.</p></div><a class="head-link" href="<?= e(url('technician/jobs.php?status=completed')) ?>">Job history <i class="bi bi-arrow-right"></i></a></div>
    <div class="ff-card-body ff-card-body-flush">
      <?php if (!$completedJobs): ?>
        <div class="empty-state empty-state-sm"><div class="empty-icon"><i class="bi bi-patch-check"></i></div><h3>No completed jobs yet</h3><p>Finished repairs will be saved here with their full history.</p></div>
      <?php else: ?>
        <div class="table-wrap"><table class="ff-table ff-table-compact"><thead><tr><th>Job</th><th>Property</th><th>Completed</th><th></th></tr></thead><tbody>
          <?php foreach ($completedJobs as $j): ?>
            <tr><td><a class="cell-title" href="<?= e(url('request.php?id=' . (int) $j['id'])) ?>"><?= e($j['title']) ?></a><span class="cell-sub">#<?= (int) $j['id'] ?> · <?= e($j['category_name'] ?: 'Uncategorised') ?></span></td><td><?= e($j['property_name']) ?><?= $j['unit_number'] ? ', ' . e($j['unit_number']) : '' ?></td><td class="cell-nowrap"><?= e(format_date($j['tech_completed_at'], 'M j, Y')) ?></td><td class="text-end"><a href="<?= e(url('request.php?id=' . (int) $j['id'])) ?>" class="btn btn-soft btn-sm">View</a></td></tr>
          <?php endforeach; ?>
        </tbody></table></div>
      <?php endif; ?>
    </div>
  </div>
  <div class="ff-card">
    <div class="ff-card-head"><div><h2>Latest job activity</h2><p>Updates on the jobs assigned to you.</p></div></div>
    <div class="ff-card-body">
      <?php if (!$activity): ?><div class="empty-state empty-state-sm"><div class="empty-icon"><i class="bi bi-activity"></i></div><h3>No activity yet</h3><p>Updates on your jobs will show here.</p></div><?php else: ?>
        <div class="d-grid gap-3">
          <?php foreach ($activity as $a): ?>
            <div class="d-flex gap-3"><span class="timeline-dot <?= e($a['type']) ?>"><i class="bi <?= $a['type'] === 'completion' ? 'bi-check2' : ($a['type'] === 'assignment' ? 'bi-person' : ($a['type'] === 'note' ? 'bi-chat-left-text' : 'bi-arrow-repeat')) ?>"></i></span><div><strong style="font-size:.84rem;color:var(--navy)"><a href="<?= e(url('request.php?id=' . (int) $a['request_id'])) ?>" style="color:inherit"><?= e($a['request_title']) ?></a></strong><p class="mb-1 text-muted-ff" style="font-size:.82rem"><?= e($a['message']) ?></p><small class="text-muted-ff" style="font-size:.72rem"><?= e(time_ago($a['created_at'])) ?></small></div></div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>
<?php include __DIR__ . '/../includes/app_footer.php'; ?>
