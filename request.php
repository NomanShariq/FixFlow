<?php
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/includes/ai.php';
$user = require_login();
$userId = (int) $user['id'];
$requestId = (int) get_str('id', '0');
$request = $requestId > 0 ? request_for_user($requestId, $user) : null;
if (!$request) {
    abort_page(404, 'Request not found', 'This maintenance request does not exist, or you do not have permission to view it.');
}

$statuses = ['submitted', 'under_review', 'approved', 'assigned', 'in_progress', 'completed', 'rejected'];
$priorities = ['low', 'medium', 'high', 'urgent'];

if (is_post()) {
    require_csrf();
    $action = post_str('action');
    $pdo = db();
    $role = $user['role'];
    $isOwnerLandlord = $role === 'landlord' && (int) $request['landlord_id'] === $userId;
    $isAssignedTech = $role === 'technician' && (int) ($request['technician_id'] ?? 0) === $userId;
    $addUpdate = static function (string $type, string $message) use ($pdo, $requestId, $userId): void {
        $pdo->prepare('INSERT INTO maintenance_updates (request_id, user_id, type, message) VALUES (?, ?, ?, ?)')->execute([$requestId, $userId, $type, $message]);
    };
    $currentStatus = $request['status'];

    try {
        if ($isOwnerLandlord && $action === 'approve') {
            if (!in_array($currentStatus, ['submitted', 'under_review'], true)) {
                throw new RuntimeException('Only new or under-review requests can be approved.');
            }
            $pdo->prepare("UPDATE maintenance_requests SET status = 'approved', approved_at = NOW(), rejection_reason = NULL WHERE id = ?")->execute([$requestId]);
            $addUpdate('approval', 'Request approved by ' . $user['full_name'] . '.');
            notify_user((int) $request['tenant_id'], 'request_update', 'Request approved: ' . $request['title'], $user['full_name'] . ' approved your request. A technician will be assigned soon.', 'request.php?id=' . $requestId);
            log_activity($userId, 'request.approved', 'request', $requestId, $user['full_name'] . ' approved request #' . $requestId . '.');
            flash('success', 'Request approved. Assign a technician when you are ready.');
        } elseif ($isOwnerLandlord && $action === 'reject') {
            if (!in_array($currentStatus, ['submitted', 'under_review', 'approved'], true)) {
                throw new RuntimeException('This request can no longer be rejected.');
            }
            $reason = post_str('rejection_reason');
            if (mb_strlen($reason) < 5 || mb_strlen($reason) > 500) {
                throw new RuntimeException('Give the tenant a clear rejection reason (5–500 characters).');
            }
            $pdo->prepare("UPDATE maintenance_requests SET status = 'rejected', rejection_reason = ? WHERE id = ?")->execute([$reason, $requestId]);
            $addUpdate('rejection', 'Request rejected: ' . $reason);
            notify_user((int) $request['tenant_id'], 'rejected', 'Request not approved: ' . $request['title'], 'Reason: ' . $reason, 'request.php?id=' . $requestId);
            log_activity($userId, 'request.rejected', 'request', $requestId, $user['full_name'] . ' rejected request #' . $requestId . '.');
            flash('success', 'The request was rejected and the tenant was notified with your reason.');
        } elseif ($isOwnerLandlord && $action === 'assign') {
            if (!in_array($currentStatus, ['approved', 'assigned', 'in_progress'], true)) {
                throw new RuntimeException('Approve the request before assigning a technician.');
            }
            $techId = (int) post_str('technician_id', '0');
            $techStmt = $pdo->prepare("SELECT id, full_name FROM users WHERE id = ? AND role = 'technician' AND status = 'active'");
            $techStmt->execute([$techId]);
            $tech = $techStmt->fetch();
            if (!$tech) {
                throw new RuntimeException('Choose an active technician.');
            }
            $pdo->beginTransaction();
            if (!empty($request['technician_id'])) {
                $pdo->prepare("UPDATE technician_assignments SET technician_id = ?, assigned_by = ?, status = 'assigned', notes = NULL, assigned_at = NOW(), accepted_at = NULL, started_at = NULL, completed_at = NULL WHERE request_id = ?")->execute([$techId, $userId, $requestId]);
            } else {
                $pdo->prepare("INSERT INTO technician_assignments (request_id, technician_id, assigned_by, status) VALUES (?, ?, ?, 'assigned')")->execute([$requestId, $techId, $userId]);
            }
            $pdo->prepare("UPDATE maintenance_requests SET status = 'assigned', approved_at = COALESCE(approved_at, NOW()) WHERE id = ?")->execute([$requestId]);
            $addUpdate('assignment', $tech['full_name'] . ' assigned to the request by ' . $user['full_name'] . '.');
            $pdo->commit();
            notify_user($techId, 'assignment', 'New job assigned: ' . $request['title'], $user['full_name'] . ' assigned you to request #' . $requestId . ' at ' . $request['property_name'] . ($request['unit_number'] ? ', Unit ' . $request['unit_number'] : '') . '. Priority: ' . ucfirst($request['priority']) . '.', 'request.php?id=' . $requestId);
            notify_user((int) $request['tenant_id'], 'assignment', 'Technician assigned to your request', $tech['full_name'] . ' has been assigned to "' . $request['title'] . '". You can view their contact details and follow progress here.', 'request.php?id=' . $requestId);
            log_activity($userId, 'technician.assigned', 'request', $requestId, $user['full_name'] . ' assigned ' . $tech['full_name'] . ' to request #' . $requestId . '.');
            flash('success', $tech['full_name'] . ' has been assigned and notified.');
        } elseif ($isOwnerLandlord && $action === 'note') {
            if (in_array($currentStatus, ['rejected'], true)) {
                throw new RuntimeException('Notes cannot be added to a rejected request.');
            }
            $note = post_str('note');
            if (mb_strlen($note) < 3 || mb_strlen($note) > 1000) {
                throw new RuntimeException('Write a note between 3 and 1,000 characters.');
            }
            $addUpdate('note', 'Landlord note: ' . $note);
            $targets = [(int) $request['tenant_id']];
            if (!empty($request['technician_id'])) { $targets[] = (int) $request['technician_id']; }
            foreach (array_unique($targets) as $target) {
                notify_user($target, 'message', 'New note on: ' . $request['title'], $user['full_name'] . ' added a note: ' . mb_substr($note, 0, 160), 'request.php?id=' . $requestId);
            }
            log_activity($userId, 'request.note', 'request', $requestId, $user['full_name'] . ' added a note to request #' . $requestId . '.');
            flash('success', 'Note added to the request timeline.');
        } elseif ($isAssignedTech && $action === 'accept') {
            if (($request['assignment_status'] ?? '') !== 'assigned') {
                throw new RuntimeException('This job is not waiting for acceptance.');
            }
            $pdo->prepare("UPDATE technician_assignments SET status = 'accepted', accepted_at = NOW() WHERE request_id = ? AND technician_id = ?")->execute([$requestId, $userId]);
            $addUpdate('status', $user['full_name'] . ' accepted the job.');
            notify_user((int) $request['landlord_id'], 'request_update', 'Job accepted: ' . $request['title'], $user['full_name'] . ' accepted the assigned job and will start the repair soon.', 'request.php?id=' . $requestId);
            notify_user((int) $request['tenant_id'], 'request_update', 'Technician accepted your request', $user['full_name'] . ' accepted "' . $request['title'] . '" and will update you when work starts.', 'request.php?id=' . $requestId);
            log_activity($userId, 'job.accepted', 'request', $requestId, $user['full_name'] . ' accepted job #' . $requestId . '.');
            flash('success', 'Job accepted. Start the repair when you arrive on site.');
        } elseif ($isAssignedTech && $action === 'start') {
            if (($request['assignment_status'] ?? '') !== 'accepted') {
                throw new RuntimeException('Accept the job before starting the repair.');
            }
            $pdo->beginTransaction();
            $pdo->prepare("UPDATE technician_assignments SET status = 'in_progress', started_at = COALESCE(started_at, NOW()) WHERE request_id = ? AND technician_id = ?")->execute([$requestId, $userId]);
            $pdo->prepare("UPDATE maintenance_requests SET status = 'in_progress' WHERE id = ?")->execute([$requestId]);
            $addUpdate('status', 'Repair started by ' . $user['full_name'] . '.');
            $pdo->commit();
            notify_user((int) $request['tenant_id'], 'repair_started', 'Repair started: ' . $request['title'], $user['full_name'] . ' started work on your request at ' . $request['property_name'] . '.', 'request.php?id=' . $requestId);
            notify_user((int) $request['landlord_id'], 'repair_started', 'Repair started: ' . $request['title'], $user['full_name'] . ' started work on request #' . $requestId . '.', 'request.php?id=' . $requestId);
            log_activity($userId, 'job.started', 'request', $requestId, $user['full_name'] . ' started job #' . $requestId . '.');
            flash('success', 'Repair marked as in progress. The tenant and landlord were notified.');
        } elseif ($isAssignedTech && $action === 'tech_note') {
            if (!in_array($request['assignment_status'] ?? '', ['accepted', 'in_progress'], true)) {
                throw new RuntimeException('Accept or start the job before adding repair notes.');
            }
            $note = post_str('note');
            if (mb_strlen($note) < 3 || mb_strlen($note) > 1000) {
                throw new RuntimeException('Write a note between 3 and 1,000 characters.');
            }
            $addUpdate('note', 'Technician note: ' . $note);
            notify_user((int) $request['tenant_id'], 'message', 'New repair note: ' . $request['title'], $user['full_name'] . ' added a progress note: ' . mb_substr($note, 0, 160), 'request.php?id=' . $requestId);
            notify_user((int) $request['landlord_id'], 'message', 'New repair note: ' . $request['title'], $user['full_name'] . ' added a progress note: ' . mb_substr($note, 0, 160), 'request.php?id=' . $requestId);
            log_activity($userId, 'job.note', 'request', $requestId, $user['full_name'] . ' added a repair note to job #' . $requestId . '.');
            flash('success', 'Repair note added and both parties notified.');
        } elseif ($isAssignedTech && $action === 'upload_evidence') {
            if (!in_array($request['assignment_status'] ?? '', ['accepted', 'in_progress'], true)) {
                throw new RuntimeException('Accept or start the job before uploading evidence.');
            }
            $kind = post_str('kind', 'before');
            if (!in_array($kind, ['before', 'after'], true)) { $kind = 'before'; }
            $upload = handle_image_upload('evidence', 'maintenance');
            if (!$upload) { throw new RuntimeException('Choose a photo to upload.'); }
            $pdo->prepare('INSERT INTO request_attachments (request_id, uploaded_by, file_path, original_name, mime_type, file_size, kind) VALUES (?, ?, ?, ?, ?, ?, ?)')->execute([$requestId, $userId, $upload['path'], $upload['original_name'], $upload['mime_type'], $upload['file_size'], $kind]);
            $addUpdate('note', ucfirst($kind) . ' photo uploaded by ' . $user['full_name'] . '.');
            log_activity($userId, 'job.evidence', 'request', $requestId, $user['full_name'] . ' uploaded a ' . $kind . ' photo for job #' . $requestId . '.');
            flash('success', ucfirst($kind) . ' photo uploaded. It is visible only to people on this request.');
        } elseif ($isAssignedTech && $action === 'complete') {
            if (($request['assignment_status'] ?? '') !== 'in_progress') {
                throw new RuntimeException('Start the repair before marking it complete.');
            }
            $afterCount = $pdo->prepare("SELECT COUNT(*) FROM request_attachments WHERE request_id = ? AND kind = 'after'");
            $afterCount->execute([$requestId]);
            if ((int) $afterCount->fetchColumn() < 1) {
                throw new RuntimeException('Upload at least one after photo as completion evidence before closing the job.');
            }
            $pdo->beginTransaction();
            $pdo->prepare("UPDATE technician_assignments SET status = 'completed', completed_at = NOW() WHERE request_id = ? AND technician_id = ?")->execute([$requestId, $userId]);
            $pdo->prepare("UPDATE maintenance_requests SET status = 'completed', completed_at = NOW() WHERE id = ?")->execute([$requestId]);
            $addUpdate('completion', 'Work completed by ' . $user['full_name'] . ' with completion evidence attached.');
            $pdo->commit();
            notify_user((int) $request['tenant_id'], 'completed', 'Repair completed: ' . $request['title'], $user['full_name'] . ' completed the repair. You can now view the repair notes and evidence.', 'request.php?id=' . $requestId);
            notify_user((int) $request['landlord_id'], 'completed', 'Repair completed: ' . $request['title'], $user['full_name'] . ' marked request #' . $requestId . ' as completed. Review the work and record the expense if needed.', 'request.php?id=' . $requestId);
            log_activity($userId, 'job.completed', 'request', $requestId, $user['full_name'] . ' completed job #' . $requestId . '.');
            flash('success', 'Job completed. The tenant and landlord have been notified.');
        } else {
            throw new RuntimeException('You do not have permission to perform that action.');
        }
    } catch (RuntimeException $e) {
        if (isset($pdo) && $pdo->inTransaction()) { $pdo->rollBack(); }
        flash('error', $e->getMessage());
    } catch (Throwable $e) {
        if (isset($pdo) && $pdo->inTransaction()) { $pdo->rollBack(); }
        error_log('Request action failed: ' . $e->getMessage());
        flash('error', 'The action could not be completed. Please try again.');
    }
    redirect('request.php?id=' . $requestId);
}

// Refresh request and related data after redirects/actions
$request = request_for_user($requestId, $user);
$attStmt = db()->prepare('SELECT a.*, u.full_name AS uploader_name FROM request_attachments a JOIN users u ON u.id = a.uploaded_by WHERE a.request_id = ? ORDER BY a.id ASC');
$attStmt->execute([$requestId]);
$attachments = $attStmt->fetchAll();
$afterCount = count(array_filter($attachments, static fn($a) => $a['kind'] === 'after'));

$updStmt = db()->prepare('SELECT mu.*, u.full_name AS user_name, u.role AS user_role FROM maintenance_updates mu LEFT JOIN users u ON u.id = mu.user_id WHERE mu.request_id = ? ORDER BY mu.created_at DESC, mu.id DESC');
$updStmt->execute([$requestId]);
$updates = $updStmt->fetchAll();

$msgStmt = db()->prepare('SELECT m.*, s.full_name AS sender_name FROM messages m JOIN users s ON s.id = m.sender_id WHERE m.request_id = ? ORDER BY m.id DESC LIMIT 3');
$msgStmt->execute([$requestId]);
$recentMessages = array_reverse($msgStmt->fetchAll());
$msgCountStmt = db()->prepare('SELECT COUNT(*) FROM messages WHERE request_id = ?');
$msgCountStmt->execute([$requestId]);
$messageCount = (int) $msgCountStmt->fetchColumn();

$technicians = [];
if ($user['role'] === 'landlord' && (int) $request['landlord_id'] === $userId) {
    $technicians = db()->query("SELECT id, full_name FROM users WHERE role = 'technician' AND status = 'active' ORDER BY full_name")->fetchAll();
}

$sm = status_meta($request['status']);
$pm = priority_meta($request['priority']);
$backLinks = [
    'tenant' => ['tenant/requests.php', 'My requests'],
    'landlord' => ['landlord/requests.php', 'Maintenance'],
    'technician' => ['technician/jobs.php', 'My jobs'],
    'admin' => ['admin/requests.php', 'All requests'],
];
[$backHref, $backLabel] = $backLinks[$user['role']] ?? ['index.php', 'Home'];
$isOwnerLandlord = $user['role'] === 'landlord' && (int) $request['landlord_id'] === $userId;
$isAssignedTech = $user['role'] === 'technician' && (int) ($request['technician_id'] ?? 0) === $userId;
$timelineIcons = ['status' => 'bi-arrow-repeat', 'note' => 'bi-chat-left-text', 'approval' => 'bi-check2', 'rejection' => 'bi-x-lg', 'assignment' => 'bi-person', 'completion' => 'bi-patch-check', 'system' => 'bi-gear'];

$pageTitle = 'Request #' . $requestId . ' · ' . $request['title'] . ' · FixFlow';
$topbarTitle = 'Request #' . $requestId;
$topbarCrumb = role_label($user['role']) . ' workspace · ' . $sm['label'];
$activePage = in_array($user['role'], ['tenant', 'landlord', 'technician'], true) ? 'requests' : 'requests';
if ($user['role'] === 'technician') { $activePage = 'jobs'; }
if ($user['role'] === 'tenant') { $activePage = ''; }
$pageScripts = [];
include __DIR__ . '/includes/app_header.php';
?>
<div class="mb-3"><a href="<?= e(url($backHref)) ?>" class="head-link" style="font-size:.84rem;font-weight:800"><i class="bi bi-arrow-left"></i> Back to <?= e($backLabel) ?></a></div>

<div class="request-hero">
  <div class="request-hero-top">
    <div>
      <div class="request-badges mb-1"><span class="status-pill <?= e($sm['class']) ?>"><?= e($sm['label']) ?></span><span class="priority-pill <?= e($pm['class']) ?>"><?= e($pm['label']) ?> priority</span><span class="role-pill"><i class="bi <?= e($request['category_icon'] ?: 'bi-tools') ?> me-1"></i><?= e($request['category_name'] ?: 'Uncategorised') ?></span></div>
      <h1><?= e($request['title']) ?></h1>
      <div class="request-meta">
        <span><i class="bi bi-hash"></i>Request #<?= (int) $request['id'] ?></span>
        <span><i class="bi bi-buildings"></i><?= e($request['property_name']) ?><?= $request['unit_number'] ? ', Unit ' . e($request['unit_number']) : '' ?></span>
        <span><i class="bi bi-geo-alt"></i><?= e($request['property_city']) ?></span>
        <span><i class="bi bi-clock"></i>Submitted <?= e(format_date($request['created_at'], 'M j, Y · g:i A')) ?></span>
      </div>
    </div>
    <div class="d-flex gap-2 flex-wrap">
      <a href="<?= e(url('messages.php?request=' . $requestId)) ?>" class="btn btn-brand btn-sm"><i class="bi bi-chat-dots"></i> Message<?= $messageCount > 0 ? ' (' . $messageCount . ')' : '' ?></a>
      <a href="<?= e(url('request.php?id=' . $requestId)) ?>" class="btn btn-soft btn-sm" data-refresh><i class="bi bi-arrow-clockwise"></i> Refresh</a>
    </div>
  </div>
</div>

<?php if ($request['status'] === 'rejected' && $request['rejection_reason']): ?>
  <div class="ff-alert error"><i class="bi bi-x-octagon-fill"></i><div><strong>This request was not approved.</strong><br><?= e($request['rejection_reason']) ?></div></div>
<?php elseif ($request['status'] === 'completed'): ?>
  <div class="ff-alert success"><i class="bi bi-patch-check-fill"></i><div><strong>Work completed</strong> on <?= e(format_date($request['completed_at'], 'M j, Y · g:i A')) ?> by <?= e($request['technician_name'] ?: 'the assigned technician') ?>. The full repair record is kept below.</div></div>
<?php endif; ?>

<div class="detail-grid">
  <div class="stack">
    <div class="ff-card">
      <div class="ff-card-head"><div><h2>Issue description</h2><p>What the tenant reported and any AI-assisted summary.</p></div></div>
      <div class="ff-card-body">
        <div class="description-block"><?= e($request['description']) ?></div>
        <?php if ($request['additional_notes']): ?><div class="quote-note"><strong>Additional notes:</strong> <?= e($request['additional_notes']) ?></div><?php endif; ?>
        <?php if ($request['ai_summary']): ?>
          <div class="ai-panel mt-4">
            <div class="ai-panel-head"><strong><i class="bi bi-stars"></i> Request summary</strong><span class="ai-mode-badge <?= $request['ai_mode'] === 'ai' ? 'ai' : '' ?>"><i class="bi <?= $request['ai_mode'] === 'ai' ? 'bi-stars' : 'bi-cpu' ?>"></i><?= $request['ai_mode'] === 'ai' ? 'AI generated' : 'Demo mode rules' ?></span></div>
            <div class="ai-result-card"><?= e($request['ai_summary']) ?></div>
          </div>
        <?php endif; ?>
      </div>
    </div>

    <div class="ff-card">
      <div class="ff-card-head"><div><h2>Photos &amp; evidence</h2><p>Issue photos and technician completion evidence. Only request participants can open these images.</p></div><span class="role-pill"><?= count($attachments) ?> file<?= count($attachments) === 1 ? '' : 's' ?></span></div>
      <div class="ff-card-body">
        <?php if (!$attachments): ?>
          <div class="attachment-empty"><i class="bi bi-images"></i>No photos have been attached to this request yet.</div>
        <?php else: ?>
          <div class="evidence-grid">
            <?php foreach ($attachments as $a): $kindLabel = ['issue' => 'Issue photo', 'before' => 'Before photo', 'after' => 'After photo', 'evidence' => 'Evidence'][$a['kind']] ?? 'Photo'; ?>
              <a class="evidence-item" href="<?= e(attachment_url((int) $a['id'])) ?>" target="_blank" rel="noopener" title="Open image in a new tab">
                <img src="<?= e(attachment_url((int) $a['id'])) ?>" alt="<?= e($kindLabel . ' for request #' . $requestId) ?>" loading="lazy">
                <span><?= e($kindLabel) ?><em><?= e($a['uploader_name']) ?></em></span>
              </a>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>

    <div class="ff-card">
      <div class="ff-card-head"><div><h2>Request timeline</h2><p>Every status change, assignment and note, newest first.</p></div><span class="role-pill"><?= count($updates) ?> update<?= count($updates) === 1 ? '' : 's' ?></span></div>
      <div class="ff-card-body">
        <ol class="timeline">
          <?php foreach ($updates as $u): ?>
            <li class="timeline-item">
              <span class="timeline-dot <?= e($u['type']) ?>"><i class="bi <?= e($timelineIcons[$u['type']] ?? 'bi-circle') ?>"></i></span>
              <div class="timeline-body"><strong><?= e(ucfirst($u['type'])) ?> update</strong><p><?= e($u['message']) ?></p><small><?= e($u['user_name'] ?: 'FixFlow system') ?><?= $u['user_role'] ? ' · ' . e(role_label($u['user_role'])) : '' ?> · <?= e(format_date($u['created_at'], 'M j, Y · g:i A')) ?></small></div>
            </li>
          <?php endforeach; ?>
        </ol>
      </div>
    </div>

    <div class="ff-card">
      <div class="ff-card-head"><div><h2>Conversation</h2><p>Messages linked to this request.</p></div><a class="head-link" href="<?= e(url('messages.php?request=' . $requestId)) ?>">Open conversation <i class="bi bi-arrow-right"></i></a></div>
      <div class="ff-card-body">
        <?php if (!$recentMessages): ?>
          <div class="attachment-empty"><i class="bi bi-chat-dots"></i>No messages yet. Start the conversation from the message button above.</div>
        <?php else: ?>
          <div class="d-grid gap-3">
            <?php foreach ($recentMessages as $m): ?>
              <div><div class="d-flex align-items-center justify-content-between gap-2 mb-1"><strong style="font-size:.82rem;color:var(--navy)"><?= e($m['sender_name']) ?></strong><small class="text-muted-ff" style="font-size:.7rem"><?= e(time_ago($m['created_at'])) ?></small></div><div class="ai-result-card" style="padding:10px 12px"><?= e($m['body']) ?></div></div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div class="stack">
    <div class="ff-card">
      <div class="ff-card-head"><div><h2>People &amp; property</h2><p>Who is involved and where the issue is.</p></div></div>
      <div class="ff-card-body">
        <dl class="meta-list">
          <div><dt>Property</dt><dd><?= e($request['property_name']) ?><br><span class="fw-normal text-muted-ff" style="font-size:.78rem"><?= e($request['property_address']) ?>, <?= e($request['property_city']) ?></span></dd></div>
          <div><dt>Unit</dt><dd><?= $request['unit_number'] ? e($request['unit_number']) : 'Not specified' ?></dd></div>
          <div><dt>Tenant</dt><dd><?= e($request['tenant_name']) ?><br><span class="fw-normal" style="font-size:.78rem"><a href="mailto:<?= e($request['tenant_email']) ?>"><?= e($request['tenant_email']) ?></a><?php if ($request['tenant_phone']): ?><br><a href="tel:<?= e($request['tenant_phone']) ?>"><?= e($request['tenant_phone']) ?></a><?php endif; ?></span></dd></div>
          <div><dt>Landlord</dt><dd><?= e($request['landlord_name']) ?><br><span class="fw-normal" style="font-size:.78rem"><a href="mailto:<?= e($request['landlord_email']) ?>"><?= e($request['landlord_email']) ?></a><?php if ($request['landlord_phone']): ?><br><a href="tel:<?= e($request['landlord_phone']) ?>"><?= e($request['landlord_phone']) ?></a><?php endif; ?></span></dd></div>
          <div><dt>Technician</dt><dd><?php if ($request['technician_name']): ?><?= e($request['technician_name']) ?><br><span class="fw-normal" style="font-size:.78rem"><a href="mailto:<?= e($request['technician_email']) ?>"><?= e($request['technician_email']) ?></a><?php if ($request['technician_phone']): ?><br><a href="tel:<?= e($request['technician_phone']) ?>"><?= e($request['technician_phone']) ?></a><?php endif; ?></span><?php else: ?><span class="fw-normal text-muted-ff">Not assigned yet</span><?php endif; ?></dd></div>
          <?php if (!empty($request['assignment_status'])): ?>
            <div><dt>Job status</dt><dd><span class="status-pill <?= e(status_meta($request['status'])['class']) ?>"><?= e(ucwords(str_replace('_', ' ', $request['assignment_status']))) ?></span></dd></div>
            <div><dt>Assigned</dt><dd><?= e(format_date($request['assigned_at'] ?? null, 'M j, Y')) ?></dd></div>
            <?php if ($request['accepted_at']): ?><div><dt>Accepted</dt><dd><?= e(format_date($request['accepted_at'], 'M j, Y · g:i A')) ?></dd></div><?php endif; ?>
            <?php if ($request['started_at']): ?><div><dt>Repair started</dt><dd><?= e(format_date($request['started_at'], 'M j, Y · g:i A')) ?></dd></div><?php endif; ?>
            <?php if ($request['tech_completed_at']): ?><div><dt>Completed</dt><dd><?= e(format_date($request['tech_completed_at'], 'M j, Y · g:i A')) ?></dd></div><?php endif; ?>
          <?php endif; ?>
        </dl>
      </div>
    </div>

    <?php if ($isOwnerLandlord): ?>
      <div class="ff-card">
        <div class="ff-card-head"><div><h2>Manage request</h2><p>Decide, assign and keep the tenant informed.</p></div></div>
        <div class="ff-card-body">
          <?php if (in_array($request['status'], ['submitted', 'under_review'], true)): ?>
            <p class="form-section-title">Review</p>
            <form method="post" action="<?= e(url('request.php?id=' . $requestId)) ?>" class="mb-2">
              <?= csrf_field() ?><input type="hidden" name="action" value="approve">
              <button type="submit" class="btn btn-brand w-100" data-confirm="Approve this request? You can assign a technician next." data-confirm-title="Approve request" data-confirm-label="Approve request" data-confirm-style="brand"><i class="bi bi-check2-circle"></i> Approve request</button>
            </form>
            <form method="post" action="<?= e(url('request.php?id=' . $requestId)) ?>" class="mt-3">
              <?= csrf_field() ?><input type="hidden" name="action" value="reject">
              <label class="form-label" for="rejection_reason">Not approving? Give a clear reason</label>
              <textarea class="form-control mb-2" id="rejection_reason" name="rejection_reason" rows="3" required minlength="5" maxlength="500" placeholder="Explain why this request is outside maintenance or what the tenant should do instead."></textarea>
              <button type="submit" class="btn btn-danger-soft w-100" data-confirm="Reject this request and send the reason to the tenant?" data-confirm-title="Reject request" data-confirm-label="Reject request"><i class="bi bi-x-circle"></i> Reject request</button>
            </form>
          <?php elseif (in_array($request['status'], ['approved', 'assigned', 'in_progress'], true)): ?>
            <p class="form-section-title"><?= $request['technician_id'] ? 'Reassign technician' : 'Assign a technician' ?></p>
            <?php if ($technicians): ?>
              <form method="post" action="<?= e(url('request.php?id=' . $requestId)) ?>" class="mb-2">
                <?= csrf_field() ?><input type="hidden" name="action" value="assign">
                <label class="form-label" for="technician_id">Technician</label>
                <select class="form-select mb-2" id="technician_id" name="technician_id" required>
                  <option value="">Choose a technician</option>
                  <?php foreach ($technicians as $t): ?><option value="<?= (int) $t['id'] ?>" <?= (int) ($request['technician_id'] ?? 0) === (int) $t['id'] ? 'selected' : '' ?>><?= e($t['full_name']) ?></option><?php endforeach; ?>
                </select>
                <button type="submit" class="btn btn-brand w-100" data-confirm="<?= $request['technician_id'] ? 'Reassign this job? The new technician will be notified.' : 'Assign this technician and notify them about the job?' ?>" data-confirm-title="Assign technician" data-confirm-label="Assign technician" data-confirm-style="brand"><i class="bi bi-person-check"></i> <?= $request['technician_id'] ? 'Update technician' : 'Assign technician' ?></button>
              </form>
            <?php else: ?><div class="ff-alert warning"><i class="bi bi-exclamation-triangle"></i><div>No active technicians are available. Ask an administrator to activate a technician account.</div></div><?php endif; ?>
            <hr class="divider-soft my-3">
            <p class="form-section-title">Add a repair note</p>
            <form method="post" action="<?= e(url('request.php?id=' . $requestId)) ?>">
              <?= csrf_field() ?><input type="hidden" name="action" value="note">
              <label class="form-label" for="landlord_note">Note for the tenant<?= $request['technician_id'] ? ' and technician' : '' ?></label>
              <textarea class="form-control mb-2" id="landlord_note" name="note" rows="3" required minlength="3" maxlength="1000" placeholder="e.g. Please make sure the side gate is unlocked for access."></textarea>
              <button type="submit" class="btn btn-soft w-100"><i class="bi bi-chat-left-text"></i> Add note</button>
            </form>
          <?php elseif ($request['status'] === 'completed'): ?>
            <div class="ff-alert success mb-3"><i class="bi bi-patch-check-fill"></i><div><strong>Work is complete.</strong> Review the evidence and add the cost to your expense records.</div></div>
            <a href="<?= e(url('landlord/expenses.php?request=' . $requestId . '&property=' . (int) $request['property_id'])) ?>" class="btn btn-brand w-100"><i class="bi bi-receipt"></i> Record repair expense</a>
          <?php else: ?>
            <div class="ff-alert warning mb-0"><i class="bi bi-x-circle"></i><div>This request was rejected. No further workflow actions are available.</div></div>
          <?php endif; ?>
        </div>
      </div>
    <?php elseif ($isAssignedTech): ?>
      <div class="ff-card">
        <div class="ff-card-head"><div><h2>Your job</h2><p>Update progress and document the work.</p></div></div>
        <div class="ff-card-body">
          <?php if ($request['assignment_status'] === 'assigned'): ?>
            <div class="ff-alert info"><i class="bi bi-info-circle"></i><div>Review the issue and accept the job to let the landlord and tenant know you are on it.</div></div>
            <form method="post" action="<?= e(url('request.php?id=' . $requestId)) ?>">
              <?= csrf_field() ?><input type="hidden" name="action" value="accept">
              <button type="submit" class="btn btn-brand w-100"><i class="bi bi-check2-circle"></i> Accept job</button>
            </form>
          <?php elseif ($request['assignment_status'] === 'accepted'): ?>
            <p class="form-section-title">Next step</p>
            <form method="post" action="<?= e(url('request.php?id=' . $requestId)) ?>" class="mb-3">
              <?= csrf_field() ?><input type="hidden" name="action" value="start">
              <button type="submit" class="btn btn-brand w-100" data-confirm="Start the repair now? The tenant and landlord will be notified that work is in progress." data-confirm-title="Start repair" data-confirm-label="Start repair" data-confirm-style="brand"><i class="bi bi-tools"></i> Start repair</button>
            </form>
          <?php elseif ($request['assignment_status'] === 'completed'): ?>
            <div class="ff-alert success mb-0"><i class="bi bi-patch-check-fill"></i><div><strong>Job completed</strong> on <?= e(format_date($request['tech_completed_at'], 'M j, Y · g:i A')) ?>. Completion evidence and notes are saved below.</div></div>
          <?php endif; ?>

          <?php if (in_array($request['assignment_status'], ['accepted', 'in_progress'], true)): ?>
            <hr class="divider-soft my-3">
            <p class="form-section-title">Upload before / after photo</p>
            <form method="post" action="<?= e(url('request.php?id=' . $requestId)) ?>" enctype="multipart/form-data">
              <?= csrf_field() ?><input type="hidden" name="action" value="upload_evidence">
              <label class="form-label" for="kind">Photo type</label>
              <select class="form-select mb-2" id="kind" name="kind"><option value="before">Before photo</option><option value="after">After photo (completion evidence)</option></select>
              <label class="upload-zone" for="evidence">
                <i class="bi bi-camera"></i><strong>Choose a photo</strong><small>JPG, PNG, WebP or GIF · up to 5 MB</small>
                <input type="file" id="evidence" name="evidence" accept="image/jpeg,image/png,image/webp,image/gif" required data-preview="evidencePreview">
              </label>
              <div class="upload-preview" id="evidencePreview"><img src="" alt="Selected evidence preview"><div><strong></strong><small></small></div><button type="button" aria-label="Remove selected image"><i class="bi bi-x-lg"></i></button></div>
              <button type="submit" class="btn btn-brand w-100 mt-2"><i class="bi bi-cloud-arrow-up"></i> Upload photo</button>
            </form>
            <hr class="divider-soft my-3">
            <p class="form-section-title">Add a repair note</p>
            <form method="post" action="<?= e(url('request.php?id=' . $requestId)) ?>" class="mb-3">
              <?= csrf_field() ?><input type="hidden" name="action" value="tech_note">
              <label class="form-label" for="tech_note">Progress note</label>
              <textarea class="form-control mb-2" id="tech_note" name="note" rows="3" required minlength="3" maxlength="1000" placeholder="e.g. Replaced the washer and testing the joint for leaks."></textarea>
              <button type="submit" class="btn btn-soft w-100"><i class="bi bi-chat-left-text"></i> Add note</button>
            </form>
            <?php if ($request['assignment_status'] === 'in_progress'): ?>
              <hr class="divider-soft my-3">
              <p class="form-section-title">Finish the job</p>
              <?php if ($afterCount < 1): ?><div class="ff-alert warning"><i class="bi bi-camera"></i><div>Upload at least one <strong>after photo</strong> before marking the work complete.</div></div><?php else: ?><div class="ff-alert success"><i class="bi bi-check2-circle"></i><div><?= $afterCount ?> after photo<?= $afterCount === 1 ? '' : 's' ?> attached. You can mark the job complete.</div></div><?php endif; ?>
              <form method="post" action="<?= e(url('request.php?id=' . $requestId)) ?>">
                <?= csrf_field() ?><input type="hidden" name="action" value="complete">
                <button type="submit" class="btn btn-brand w-100" <?= $afterCount < 1 ? 'disabled' : '' ?> data-confirm="Mark this job as completed? This closes the repair and notifies the tenant and landlord." data-confirm-title="Complete job" data-confirm-label="Mark completed" data-confirm-style="brand"><i class="bi bi-patch-check"></i> Mark work completed</button>
              </form>
            <?php endif; ?>
          <?php endif; ?>
        </div>
      </div>
    <?php elseif ($user['role'] === 'tenant'): ?>
      <div class="ff-card">
        <div class="ff-card-head"><div><h2>What happens next</h2><p>Your request is in good hands.</p></div></div>
        <div class="ff-card-body">
          <?php if ($request['status'] === 'submitted'): ?><p class="mb-3">Your landlord has been notified and will review the request. You do not need to do anything else right now.</p>
          <?php elseif ($request['status'] === 'under_review'): ?><p class="mb-3">Your landlord is reviewing the request. You will get a notification when a decision is made.</p>
          <?php elseif ($request['status'] === 'approved'): ?><p class="mb-3">Your request is approved. A technician will be assigned shortly.</p>
          <?php elseif ($request['status'] === 'assigned'): ?><p class="mb-3"><strong><?= e($request['technician_name']) ?></strong> has been assigned<?= $request['assignment_status'] === 'accepted' ? ' and accepted the job' : '' ?>. You will be notified when the repair starts.</p>
          <?php elseif ($request['status'] === 'in_progress'): ?><p class="mb-3"><strong><?= e($request['technician_name']) ?></strong> is working on the repair. Check the timeline for progress notes.</p>
          <?php elseif ($request['status'] === 'completed'): ?><p class="mb-3">The repair is complete. Review the timeline and after photo. If something is still wrong, message your landlord from this request.</p>
          <?php else: ?><p class="mb-3">The request was not approved. Read the reason above and message your landlord if you have questions.</p><?php endif; ?>
          <a href="<?= e(url('messages.php?request=' . $requestId)) ?>" class="btn btn-brand w-100"><i class="bi bi-chat-dots"></i> Message about this request</a>
        </div>
      </div>
    <?php else: ?>
      <div class="ff-card"><div class="ff-card-body"><div class="ff-alert info mb-3"><i class="bi bi-eye"></i><div>Administrator view. Workflow actions are reserved for the landlord and assigned technician.</div></div><a href="<?= e(url('admin/requests.php')) ?>" class="btn btn-soft w-100">Back to all requests</a></div></div>
    <?php endif; ?>

    <div class="info-strip mb-0"><i class="bi bi-shield-lock"></i><span>This request is visible only to its tenant, landlord, assigned technician and platform administrators.</span></div>
  </div>
</div>
<?php include __DIR__ . '/includes/app_footer.php'; ?>
