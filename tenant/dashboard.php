<?php
require_once __DIR__ . '/../config/app.php';
$user = require_role('tenant');
$userId = (int) $user['id'];

$stmt = db()->prepare("SELECT COUNT(*) AS total, COALESCE(SUM(status IN ('submitted','under_review','approved')),0) AS pending, COALESCE(SUM(status IN ('assigned','in_progress')),0) AS active, COALESCE(SUM(status = 'completed'),0) AS completed FROM maintenance_requests WHERE tenant_id = ?");
$stmt->execute([$userId]);
$stats = $stmt->fetch();
$unread = unread_notification_count($userId);

$stmt = db()->prepare("SELECT r.*, c.name AS category_name, c.icon AS category_icon, p.name AS property_name, pu.unit_number FROM maintenance_requests r JOIN properties p ON p.id = r.property_id LEFT JOIN property_units pu ON pu.id = r.unit_id LEFT JOIN maintenance_categories c ON c.id = r.category_id WHERE r.tenant_id = ? ORDER BY r.created_at DESC, r.id DESC LIMIT 5");
$stmt->execute([$userId]);
$recent = $stmt->fetchAll();

$stmt = db()->prepare("SELECT ta.id AS assignment_id, ta.start_date, pu.id AS unit_id, pu.unit_number, pu.bedrooms, pu.bathrooms, p.id AS property_id, p.name AS property_name, p.address, p.city, p.image AS property_image, p.property_type, lu.full_name AS landlord_name, lu.email AS landlord_email, lu.phone AS landlord_phone FROM tenant_assignments ta JOIN property_units pu ON pu.id = ta.unit_id JOIN properties p ON p.id = pu.property_id JOIN users lu ON lu.id = p.landlord_id WHERE ta.tenant_id = ? AND ta.status = 'active' ORDER BY ta.start_date DESC");
$stmt->execute([$userId]);
$assignments = $stmt->fetchAll();
$primary = $assignments[0] ?? null;

$stmt = db()->prepare("SELECT mu.*, r.title AS request_title FROM maintenance_updates mu JOIN maintenance_requests r ON r.id = mu.request_id WHERE r.tenant_id = ? ORDER BY mu.created_at DESC, mu.id DESC LIMIT 6");
$stmt->execute([$userId]);
$activity = $stmt->fetchAll();

$pageTitle = 'Tenant Dashboard · FixFlow';
$activePage = 'dashboard';
$topbarTitle = 'Overview';
include __DIR__ . '/../includes/app_header.php';
?>
<div class="welcome-banner">
  <div>
    <p class="eyebrow">Tenant workspace</p>
    <h1>Hello, <?= e(explode(' ', $user['full_name'])[0]) ?>.</h1>
    <p><?= $primary ? 'Your home at ' . e($primary['property_name']) . ', Unit ' . e($primary['unit_number']) . ' is connected to FixFlow. Report an issue and follow every step.' : 'Your account is ready. A landlord needs to assign you to a property before you can submit a request.' ?></p>
  </div>
  <div class="welcome-actions">
    <?php if ($primary): ?><a href="<?= e(url('tenant/request-new.php')) ?>" class="btn btn-gold"><i class="bi bi-plus-lg"></i> New Request</a><?php endif; ?>
    <a href="<?= e(url('tenant/requests.php')) ?>" class="btn btn-light-soft">My requests</a>
  </div>
</div>

<div class="stat-grid">
  <div class="stat-card"><div class="stat-card-top"><span class="stat-label">Total requests</span><span class="stat-icon navy"><i class="bi bi-clipboard2-pulse"></i></span></div><div class="stat-value"><?= (int) $stats['total'] ?></div><div class="stat-meta">All requests you have submitted</div></div>
  <div class="stat-card"><div class="stat-card-top"><span class="stat-label">Pending</span><span class="stat-icon gold"><i class="bi bi-hourglass-split"></i></span></div><div class="stat-value"><?= (int) $stats['pending'] ?></div><div class="stat-meta warn"><i class="bi bi-clock"></i> Awaiting review or assignment</div></div>
  <div class="stat-card"><div class="stat-card-top"><span class="stat-label">Active repairs</span><span class="stat-icon blue"><i class="bi bi-tools"></i></span></div><div class="stat-value"><?= (int) $stats['active'] ?></div><div class="stat-meta"><i class="bi bi-person-check"></i> Assigned or in progress</div></div>
  <div class="stat-card"><div class="stat-card-top"><span class="stat-label">Completed</span><span class="stat-icon"><i class="bi bi-patch-check"></i></span></div><div class="stat-value"><?= (int) $stats['completed'] ?></div><div class="stat-meta up"><i class="bi bi-check2-circle"></i> Resolved and recorded</div></div>
</div>

<div class="dash-grid">
  <div class="ff-card">
    <div class="ff-card-head">
      <div><h2>Recent maintenance activity</h2><p>Your latest requests and where they stand.</p></div>
      <a class="head-link" href="<?= e(url('tenant/requests.php')) ?>">View all <i class="bi bi-arrow-right"></i></a>
    </div>
    <div class="ff-card-body ff-card-body-flush">
      <?php if (!$recent): ?>
        <div class="empty-state"><div class="empty-icon"><i class="bi bi-clipboard2-plus"></i></div><h3>No requests yet</h3><p>When something needs fixing, report it here and track every update in one place.</p><?php if ($primary): ?><a href="<?= e(url('tenant/request-new.php')) ?>" class="btn btn-brand btn-sm"><i class="bi bi-plus-lg"></i> Create your first request</a><?php endif; ?></div>
      <?php else: ?>
        <div class="table-wrap">
          <table class="ff-table">
            <thead><tr><th>Request</th><th>Category</th><th>Priority</th><th>Status</th><th></th></tr></thead>
            <tbody>
              <?php foreach ($recent as $r): $sm = status_meta($r['status']); $pm = priority_meta($r['priority']); ?>
                <tr>
                  <td><a class="cell-title" href="<?= e(url('request.php?id=' . (int) $r['id'])) ?>"><?= e($r['title']) ?></a><span class="cell-sub">#<?= (int) $r['id'] ?> · <?= e($r['property_name']) ?><?= $r['unit_number'] ? ', Unit ' . e($r['unit_number']) : '' ?> · <?= e(time_ago($r['created_at'])) ?></span></td>
                  <td><span class="cell-nowrap"><i class="bi <?= e($r['category_icon'] ?: 'bi-tools') ?> text-gold me-1"></i><?= e($r['category_name'] ?: 'Uncategorised') ?></span></td>
                  <td><span class="priority-pill <?= e($pm['class']) ?>"><?= e($pm['label']) ?></span></td>
                  <td><span class="status-pill <?= e($sm['class']) ?>"><?= e($sm['label']) ?></span></td>
                  <td class="text-end"><a href="<?= e(url('request.php?id=' . (int) $r['id'])) ?>" class="btn btn-soft btn-sm">View</a></td>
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
      <div class="ff-card-head"><div><h2>My home</h2><p>Assigned property and unit details.</p></div></div>
      <div class="ff-card-body">
        <?php if ($primary): ?>
          <div class="feature-row-img mb-3" style="aspect-ratio:16/9;border-radius:14px"><img src="<?= e(property_image_url($primary['property_image'])) ?>" alt="<?= e($primary['property_name']) ?>"></div>
          <h3 class="mb-1" style="font-size:1.04rem"><?= e($primary['property_name']) ?></h3>
          <p class="text-muted-ff mb-3" style="font-size:.84rem"><i class="bi bi-geo-alt me-1"></i><?= e($primary['address']) ?>, <?= e($primary['city']) ?></p>
          <div class="prop-facts mb-3">
            <span><i class="bi bi-door-open me-1"></i>Unit <?= e($primary['unit_number']) ?></span>
            <span><i class="bi bi-bed me-1"></i><?= (int) $primary['bedrooms'] ?> bed</span>
            <span><i class="bi bi-bath me-1"></i><?= e((string) (float) $primary['bathrooms']) ?> bath</span>
          </div>
          <dl class="meta-list">
            <div><dt>Landlord</dt><dd><?= e($primary['landlord_name']) ?></dd></div>
            <div><dt>Contact</dt><dd><a href="mailto:<?= e($primary['landlord_email']) ?>"><?= e($primary['landlord_email']) ?></a></dd></div>
            <div><dt>Tenant since</dt><dd><?= e(format_date($primary['start_date'])) ?></dd></div>
          </dl>
          <?php if (count($assignments) > 1): ?><p class="form-hint mt-2">You have <?= count($assignments) ?> active unit assignments. You can choose the property when you create a request.</p><?php endif; ?>
        <?php else: ?>
          <div class="empty-state empty-state-sm"><div class="empty-icon"><i class="bi bi-house-add"></i></div><h3>No property assigned yet</h3><p>Ask your landlord to assign your account to a unit. Once assigned, your home and repair history will appear here.</p></div>
        <?php endif; ?>
      </div>
    </div>

    <div class="ff-card">
      <div class="ff-card-head"><div><h2>Latest updates</h2><p>Progress from your maintenance timeline.</p></div></div>
      <div class="ff-card-body">
        <?php if (!$activity): ?>
          <div class="empty-state empty-state-sm"><div class="empty-icon"><i class="bi bi-activity"></i></div><h3>Nothing yet</h3><p>Updates from your requests will appear here.</p></div>
        <?php else: ?>
          <ol class="timeline">
            <?php foreach ($activity as $a): ?>
              <li class="timeline-item">
                <span class="timeline-dot <?= e($a['type']) ?>"><i class="bi <?= $a['type'] === 'completion' ? 'bi-check2' : ($a['type'] === 'assignment' ? 'bi-person' : ($a['type'] === 'note' ? 'bi-chat-left-text' : 'bi-arrow-repeat')) ?>"></i></span>
                <div class="timeline-body"><strong><?= e($a['request_title']) ?></strong><p><?= e($a['message']) ?></p><small><?= e(time_ago($a['created_at'])) ?></small></div>
              </li>
            <?php endforeach; ?>
          </ol>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<div class="info-strip"><i class="bi bi-bell"></i><span>You have <strong><?= $unread ?></strong> unread notification<?= $unread === 1 ? '' : 's' ?>. <a href="<?= e(url('notifications.php')) ?>" class="fw-bold">Open notification history</a> or <a href="<?= e(url('messages.php')) ?>" class="fw-bold">view messages</a>.</span></div>
<?php include __DIR__ . '/../includes/app_footer.php'; ?>
