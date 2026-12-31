<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/ai.php';
$user = require_role('tenant');
$userId = (int) $user['id'];

$stmt = db()->prepare("SELECT ta.id AS assignment_id, pu.id AS unit_id, pu.unit_number, pu.bedrooms, pu.bathrooms, p.id AS property_id, p.name AS property_name, p.address, p.city, p.image AS property_image, p.landlord_id, lu.full_name AS landlord_name, lu.email AS landlord_email FROM tenant_assignments ta JOIN property_units pu ON pu.id = ta.unit_id JOIN properties p ON p.id = pu.property_id JOIN users lu ON lu.id = p.landlord_id WHERE ta.tenant_id = ? AND ta.status = 'active' ORDER BY ta.start_date DESC");
$stmt->execute([$userId]);
$assignments = $stmt->fetchAll();
$byProperty = [];
foreach ($assignments as $a) { $byProperty[(int) $a['property_id']] = $a; }

$cats = categories(true);
$priorities = ['low' => 'Low', 'medium' => 'Medium', 'high' => 'High', 'urgent' => 'Urgent'];
$errors = [];
$form = ['property_id' => (string) ($assignments[0]['property_id'] ?? ''), 'title' => '', 'category_id' => '', 'description' => '', 'priority' => 'medium', 'additional_notes' => ''];

if (is_post()) {
    require_csrf();
    foreach (array_keys($form) as $field) { $form[$field] = post_str($field); }
    $propertyId = (int) $form['property_id'];
    $assignment = $byProperty[$propertyId] ?? null;
    if (!$assignment) {
        $errors['property_id'] = 'Choose one of your assigned properties.';
    }
    if (mb_strlen($form['title']) < 5 || mb_strlen($form['title']) > 180) {
        $errors['title'] = 'Give the request a clear title (5–180 characters).';
    }
    $categoryId = (int) $form['category_id'];
    $validCategory = false;
    foreach ($cats as $c) { if ((int) $c['id'] === $categoryId) { $validCategory = true; break; } }
    if (!$validCategory) {
        $errors['category_id'] = 'Choose a maintenance category.';
    }
    if (mb_strlen($form['description']) < 15 || mb_strlen($form['description']) > 2000) {
        $errors['description'] = 'Describe the issue in 15–2,000 characters so the technician can prepare.';
    }
    if (!isset($priorities[$form['priority']])) {
        $errors['priority'] = 'Choose a valid priority.';
    }
    if (mb_strlen($form['additional_notes']) > 1000) {
        $errors['additional_notes'] = 'Additional notes must be under 1,000 characters.';
    }

    $upload = null;
    if (!$errors) {
        try {
            $upload = handle_image_upload('image', 'maintenance');
        } catch (RuntimeException $e) {
            $errors['image'] = $e->getMessage();
        }
    }

    if (!$errors && $assignment) {
        $ai = ai_summary_for_request($form['title'], $form['description']);
        $pdo = db();
        try {
            $pdo->beginTransaction();
            $ins = $pdo->prepare('INSERT INTO maintenance_requests (property_id, unit_id, tenant_id, category_id, title, description, additional_notes, priority, status, ai_summary, ai_mode) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $ins->execute([
                $propertyId, (int) $assignment['unit_id'], $userId, $categoryId, $form['title'], $form['description'],
                $form['additional_notes'] !== '' ? $form['additional_notes'] : null, $form['priority'], 'submitted',
                $ai['summary'], $ai['mode'],
            ]);
            $requestId = (int) $pdo->lastInsertId();
            if ($upload) {
                $att = $pdo->prepare('INSERT INTO request_attachments (request_id, uploaded_by, file_path, original_name, mime_type, file_size, kind) VALUES (?, ?, ?, ?, ?, ?, ?)');
                $att->execute([$requestId, $userId, $upload['path'], $upload['original_name'], $upload['mime_type'], $upload['file_size'], 'issue']);
            }
            $upd = $pdo->prepare("INSERT INTO maintenance_updates (request_id, user_id, type, message) VALUES (?, ?, 'status', ?)");
            $upd->execute([$requestId, $userId, 'Maintenance request submitted by ' . $user['full_name'] . '.']);
            $pdo->commit();

            log_activity($userId, 'request.created', 'request', $requestId, $user['full_name'] . ' submitted request #' . $requestId . ' (' . $form['priority'] . ').');
            try {
                notify_user((int) $assignment['landlord_id'], 'new_request', 'New ' . $form['priority'] . ' request: ' . $form['title'], $user['full_name'] . ' reported "' . $form['title'] . '" at ' . $assignment['property_name'] . ', Unit ' . $assignment['unit_number'] . '. Review and approve it from your dashboard.', 'request.php?id=' . $requestId);
            } catch (Throwable $e) {
                error_log('Request notification failed: ' . $e->getMessage());
            }
            flash('success', 'Your request #' . $requestId . ' was submitted. ' . $assignment['landlord_name'] . ' has been notified.');
            redirect('request.php?id=' . $requestId);
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) { $pdo->rollBack(); }
            if ($upload && is_file(ROOT_PATH . '/' . $upload['path'])) { @unlink(ROOT_PATH . '/' . $upload['path']); }
            error_log('Request creation failed: ' . $e->getMessage());
            $errors['general'] = 'We could not save the request right now. Please try again.';
        }
    }
}

$aiMode = ai_public_mode();
$primary = $assignments[0] ?? null;
$pageTitle = 'New Request · FixFlow';
$activePage = 'new-request';
$topbarTitle = 'New Request';
$topbarCrumb = 'Tenant workspace';
$pageScripts = ['maintenance'];
include __DIR__ . '/../includes/app_header.php';
?>
<div class="page-head">
  <div><h1>Report a maintenance issue</h1><p>Give your landlord and technician the details they need to resolve it quickly.</p></div>
  <div class="page-actions"><a href="<?= e(url('tenant/requests.php')) ?>" class="btn btn-soft"><i class="bi bi-arrow-left"></i> My requests</a></div>
</div>

<?php if (!$assignments): ?>
  <div class="ff-card"><div class="empty-state"><div class="empty-icon"><i class="bi bi-house-add"></i></div><h3>No property assigned yet</h3><p>Your landlord must assign your account to a property unit before you can submit a maintenance request. Contact your landlord if you think this is a mistake.</p><a href="<?= e(url('tenant/dashboard.php')) ?>" class="btn btn-soft btn-sm">Back to overview</a></div></div>
<?php else: ?>
  <?php if ($errors): ?>
    <div class="ff-alert error" role="alert"><i class="bi bi-exclamation-octagon-fill"></i><div><strong>Please check the form.</strong><ul class="mb-0 mt-1 ps-3"><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div></div>
  <?php endif; ?>
  <form method="post" action="<?= e(url('tenant/request-new.php')) ?>" enctype="multipart/form-data" class="needs-validation" novalidate>
    <?= csrf_field() ?>
    <div class="row g-4">
      <div class="col-lg-8">
        <div class="ff-form-card">
          <h2>Request details</h2>
          <p class="text-muted-ff mb-4" style="font-size:.86rem">Fields marked with <span class="required-star">*</span> are required.</p>
          <div class="row g-3">
            <div class="col-12">
              <label class="form-label" for="property_id">Property <span class="required-star">*</span></label>
              <select class="form-select" id="property_id" name="property_id" required>
                <?php foreach ($assignments as $a): ?>
                  <option value="<?= (int) $a['property_id'] ?>" <?= (int) $form['property_id'] === (int) $a['property_id'] ? 'selected' : '' ?>><?= e($a['property_name']) ?> — Unit <?= e($a['unit_number']) ?>, <?= e($a['city']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-12">
              <label class="form-label" for="title">Request title <span class="required-star">*</span></label>
              <input type="text" class="form-control" id="title" name="title" value="<?= e($form['title']) ?>" required minlength="5" maxlength="180" placeholder="e.g. Water leaking under the kitchen sink">
              <div class="invalid-feedback">Add a short title (at least 5 characters).</div>
            </div>
            <div class="col-md-7">
              <label class="form-label" for="category">Category <span class="required-star">*</span></label>
              <select class="form-select" id="category" name="category_id" required>
                <option value="">Select a category</option>
                <?php foreach ($cats as $c): ?><option value="<?= (int) $c['id'] ?>" <?= (int) $form['category_id'] === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
              </select>
              <div class="invalid-feedback">Choose a category. You can use the assistant below to suggest one.</div>
            </div>
            <div class="col-md-5">
              <label class="form-label" for="priority">Priority <span class="required-star">*</span></label>
              <select class="form-select" id="priority" name="priority" required>
                <?php foreach ($priorities as $key => $label): ?><option value="<?= e($key) ?>" <?= $form['priority'] === $key ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
              </select>
            </div>
            <div class="col-12">
              <label class="form-label" for="description">Description <span class="required-star">*</span></label>
              <textarea class="form-control" id="description" name="description" rows="5" required minlength="15" maxlength="2000" placeholder="What is happening? Where is it? When did it start? Include anything that makes it worse."><?= e($form['description']) ?></textarea>
              <div class="d-flex justify-content-between mt-1"><span class="form-hint">Clear details help the technician bring the right tools.</span><span class="form-hint"><span id="descCount">0</span>/2000</span></div>
              <div class="invalid-feedback">Describe the issue in at least 15 characters.</div>
            </div>
          </div>

          <div class="ai-panel mt-3" id="aiPanel">
            <div class="ai-panel-head">
              <strong><i class="bi bi-stars"></i> FixFlow AI assistant</strong>
              <span class="ai-mode-badge <?= $aiMode['mode'] === 'ai' ? 'ai' : '' ?>"><i class="bi <?= $aiMode['mode'] === 'ai' ? 'bi-stars' : 'bi-cpu' ?>"></i><?= e($aiMode['label']) ?></span>
            </div>
            <p class="ai-help"><?= e($aiMode['message']) ?> Use the assistant to suggest a category and priority, improve your wording, or check for safety warnings.</p>
            <div class="ai-actions">
              <button type="button" class="btn btn-brand btn-sm" id="aiAnalyzeBtn"><i class="bi bi-stars"></i> Analyze with AI</button>
              <button type="button" class="btn btn-soft btn-sm" id="aiImproveBtn"><i class="bi bi-pencil-square"></i> Improve description</button>
              <button type="button" class="btn btn-outline-brand btn-sm" id="aiApplyBtn" style="display:none"><i class="bi bi-check2"></i> Apply suggestion</button>
            </div>
            <div class="ai-result" id="aiResult" aria-live="polite">
              <div class="ai-result-card" id="aiResultBody"></div>
              <div class="d-flex align-items-center justify-content-between gap-2 flex-wrap mt-2"><span id="aiResultMeta"></span><span class="ai-notice" id="aiNotice"></span></div>
            </div>
          </div>

          <div class="row g-3 mt-1">
            <div class="col-12">
              <label class="form-label" for="additional_notes">Additional notes <span class="text-muted fw-normal">(optional)</span></label>
              <textarea class="form-control" id="additional_notes" name="additional_notes" rows="2" maxlength="1000" placeholder="Access instructions, best times, pets, parking or anything else useful."><?= e($form['additional_notes']) ?></textarea>
            </div>
            <div class="col-12">
              <label class="form-label" for="image">Photo of the issue <span class="text-muted fw-normal">(optional)</span></label>
              <label class="upload-zone" for="image">
                <i class="bi bi-camera"></i>
                <strong>Click to upload a photo</strong>
                <small>JPG, PNG, WebP or GIF · up to 5 MB · one image</small>
                <input type="file" id="image" name="image" accept="image/jpeg,image/png,image/webp,image/gif" data-preview="issuePreview">
              </label>
              <div class="upload-preview" id="issuePreview"><img src="" alt="Selected image preview"><div><strong></strong><small></small></div><button type="button" aria-label="Remove selected image"><i class="bi bi-x-lg"></i></button></div>
            </div>
          </div>
          <div class="form-actions">
            <button type="submit" class="btn btn-brand"><i class="bi bi-send"></i> Submit request</button>
            <a href="<?= e(url('tenant/requests.php')) ?>" class="btn btn-soft">Cancel</a>
          </div>
        </div>
      </div>
      <div class="col-lg-4">
        <div class="stack">
          <?php if ($primary): ?>
            <div class="ff-card">
              <div class="feature-row-img" style="aspect-ratio:16/9;border-radius:18px 18px 0 0"><img src="<?= e(property_image_url($primary['property_image'])) ?>" alt="<?= e($primary['property_name']) ?>"></div>
              <div class="ff-card-body">
                <p class="eyebrow mb-2" style="font-size:.66rem">Reporting from</p>
                <h3 style="font-size:1.04rem;margin-bottom:4px"><?= e($primary['property_name']) ?></h3>
                <p class="text-muted-ff mb-3" style="font-size:.82rem"><i class="bi bi-geo-alt me-1"></i><?= e($primary['address']) ?>, <?= e($primary['city']) ?></p>
                <div class="prop-facts mb-0"><span><i class="bi bi-door-open me-1"></i>Unit <?= e($primary['unit_number']) ?></span><span><i class="bi bi-person me-1"></i><?= e($primary['landlord_name']) ?></span></div>
              </div>
            </div>
          <?php endif; ?>
          <div class="ff-card">
            <div class="ff-card-head"><div><h2>What happens next?</h2></div></div>
            <div class="ff-card-body">
              <ol class="timeline">
                <li class="timeline-item"><span class="timeline-dot approval"><i class="bi bi-send"></i></span><div class="timeline-body"><strong>You submit</strong><p>Your landlord is notified straight away.</p></div></li>
                <li class="timeline-item"><span class="timeline-dot assignment"><i class="bi bi-person-check"></i></span><div class="timeline-body"><strong>Landlord reviews &amp; assigns</strong><p>You can follow the status from your request page.</p></div></li>
                <li class="timeline-item"><span class="timeline-dot note"><i class="bi bi-tools"></i></span><div class="timeline-body"><strong>Technician repairs</strong><p>Progress notes and evidence appear in the timeline.</p></div></li>
                <li class="timeline-item"><span class="timeline-dot completion"><i class="bi bi-patch-check"></i></span><div class="timeline-body"><strong>Completed</strong><p>Review the repair and keep the full history.</p></div></li>
              </ol>
            </div>
          </div>
          <div class="notice-demo"><i class="bi bi-info-circle"></i> <strong>Demo data notice:</strong> this workspace uses sample properties and requests for demonstration. New requests are saved to the live demo database.</div>
        </div>
      </div>
    </div>
  </form>
<?php endif; ?>
<?php
$inlineScript = <<<'JS'
(function(){
  var d=document.getElementById('description'),c=document.getElementById('descCount');
  if(d&&c){var u=function(){c.textContent=d.value.length};d.addEventListener('input',u);u();}
})();
JS;
include __DIR__ . '/../includes/app_footer.php';
?>
