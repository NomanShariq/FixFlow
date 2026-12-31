<?php
require_once __DIR__ . '/config/app.php';
$user = require_login();
$userId = (int) $user['id'];
$errors = [];
$pwErrors = [];

if (is_post()) {
    require_csrf();
    $action = post_str('action');
    if ($action === 'update_profile') {
        $fullName = post_str('full_name');
        $email = strtolower(post_str('email'));
        $phone = post_str('phone');
        if (mb_strlen($fullName) < 2 || mb_strlen($fullName) > 120) { $errors['full_name'] = 'Enter your full name (2–120 characters).'; }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190) { $errors['email'] = 'Enter a valid email address.'; }
        if ($phone !== '' && !preg_match('/^[0-9+()\-.\s]{7,30}$/', $phone)) { $errors['phone'] = 'Enter a valid phone number or leave it blank.'; }
        if (!$errors) {
            $check = db()->prepare('SELECT id FROM users WHERE email = ? AND id <> ? LIMIT 1');
            $check->execute([$email, $userId]);
            if ($check->fetch()) { $errors['email'] = 'That email address is already used by another account.'; }
        }
        $avatar = null;
        if (!$errors) {
            try { $avatar = handle_image_upload('avatar', 'profiles'); } catch (RuntimeException $e) { $errors['avatar'] = $e->getMessage(); }
        }
        if (!$errors) {
            if ($avatar) {
                $old = $user['avatar'];
                db()->prepare('UPDATE users SET full_name = ?, email = ?, phone = ?, avatar = ? WHERE id = ?')->execute([$fullName, $email, $phone !== '' ? $phone : null, $avatar['path'], $userId]);
                if ($old && str_starts_with($old, 'uploads/profiles/') && is_file(ROOT_PATH . '/' . $old)) { @unlink(ROOT_PATH . '/' . $old); }
            } else {
                db()->prepare('UPDATE users SET full_name = ?, email = ?, phone = ? WHERE id = ?')->execute([$fullName, $email, $phone !== '' ? $phone : null, $userId]);
            }
            log_activity($userId, 'profile.updated', 'user', $userId, $user['full_name'] . ' updated their profile.');
            flash('success', 'Your profile was updated.');
            redirect('profile.php');
        }
    } elseif ($action === 'change_password') {
        $current = (string) ($_POST['current_password'] ?? '');
        $new = (string) ($_POST['new_password'] ?? '');
        $confirm = (string) ($_POST['confirm_password'] ?? '');
        $hashStmt = db()->prepare('SELECT password_hash FROM users WHERE id = ?');
        $hashStmt->execute([$userId]);
        $hash = (string) $hashStmt->fetchColumn();
        if (!password_verify($current, $hash)) { $pwErrors['current_password'] = 'Your current password is not correct.'; }
        if (strlen($new) < 8 || !preg_match('/[A-Za-z]/', $new) || !preg_match('/[0-9]/', $new)) { $pwErrors['new_password'] = 'Use at least 8 characters with at least one letter and one number.'; }
        if ($new !== $confirm) { $pwErrors['confirm_password'] = 'The new passwords do not match.'; }
        if (!$pwErrors) {
            db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([password_hash($new, PASSWORD_DEFAULT), $userId]);
            log_activity($userId, 'password.changed', 'user', $userId, $user['full_name'] . ' changed their password.');
            flash('success', 'Your password was changed successfully.');
            redirect('profile.php');
        }
    }
}

$stmt = db()->prepare('SELECT id, full_name, email, phone, role, avatar, status, last_login_at, created_at FROM users WHERE id = ?');
$stmt->execute([$userId]);
$profile = $stmt->fetch();

$counts = [];
if ($profile['role'] === 'tenant') {
    $s = db()->prepare('SELECT COUNT(*) FROM maintenance_requests WHERE tenant_id = ?'); $s->execute([$userId]); $counts['Requests submitted'] = (int) $s->fetchColumn();
    $s = db()->prepare("SELECT COUNT(*) FROM tenant_assignments WHERE tenant_id = ? AND status = 'active'"); $s->execute([$userId]); $counts['Active unit assignments'] = (int) $s->fetchColumn();
} elseif ($profile['role'] === 'landlord') {
    $s = db()->prepare('SELECT COUNT(*) FROM properties WHERE landlord_id = ?'); $s->execute([$userId]); $counts['Properties managed'] = (int) $s->fetchColumn();
    $s = db()->prepare('SELECT COUNT(*) FROM maintenance_requests r JOIN properties p ON p.id = r.property_id WHERE p.landlord_id = ?'); $s->execute([$userId]); $counts['Maintenance requests'] = (int) $s->fetchColumn();
} elseif ($profile['role'] === 'technician') {
    $s = db()->prepare('SELECT COUNT(*) FROM technician_assignments WHERE technician_id = ?'); $s->execute([$userId]); $counts['Jobs assigned'] = (int) $s->fetchColumn();
    $s = db()->prepare("SELECT COUNT(*) FROM technician_assignments WHERE technician_id = ? AND status = 'completed'"); $s->execute([$userId]); $counts['Jobs completed'] = (int) $s->fetchColumn();
} else {
    $s = db()->query('SELECT COUNT(*) FROM users'); $counts['Platform users'] = (int) $s->fetchColumn();
    $s = db()->query('SELECT COUNT(*) FROM activity_logs'); $counts['Activity records'] = (int) $s->fetchColumn();
}

$pageTitle = 'My Profile · FixFlow';
$activePage = 'profile';
$topbarTitle = 'My Profile';
$topbarCrumb = role_label($profile['role']) . ' account';
include __DIR__ . '/includes/app_header.php';
?>
<div class="ff-card mb-4">
  <div class="ff-card-body">
    <div class="profile-head">
      <span class="user-avatar user-avatar-lg"><?php if ($profile['avatar']): ?><img src="<?= e(asset($profile['avatar'])) ?>" alt="Profile photo of <?= e($profile['full_name']) ?>"><?php else: ?><?= e(initials($profile['full_name'])) ?><?php endif; ?></span>
      <div class="flex-grow-1">
        <h1><?= e($profile['full_name']) ?></h1>
        <p><span class="role-pill <?= e($profile['role']) ?>"><?= e(role_label($profile['role'])) ?></span> &nbsp; <?= e($profile['email']) ?> &nbsp;·&nbsp; Member since <?= e(format_date($profile['created_at'], 'F Y')) ?></p>
      </div>
      <div class="d-flex gap-2 flex-wrap"><?php foreach ($counts as $label => $value): ?><div class="unit-chip flex-column align-items-start"><strong><?= $value ?></strong><small><?= e($label) ?></small></div><?php endforeach; ?></div>
    </div>
  </div>
</div>

<?php if (!$errors && !$pwErrors && !is_post()): ?><?php endif; ?>
<?php if ($errors): ?><div class="ff-alert error"><i class="bi bi-exclamation-octagon-fill"></i><div><strong>Profile not saved.</strong><ul class="mb-0 mt-1 ps-3"><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div></div><?php endif; ?>
<div class="dash-grid">
  <div class="ff-form-card">
    <h2>Personal information</h2>
    <p class="text-muted-ff mb-4" style="font-size:.86rem">Keep your contact details current so the right people can reach you.</p>
    <form method="post" action="<?= e(url('profile.php')) ?>" enctype="multipart/form-data" class="needs-validation" novalidate>
      <?= csrf_field() ?><input type="hidden" name="action" value="update_profile">
      <div class="row g-3">
        <div class="col-md-6">
          <label class="form-label" for="full_name">Full name <span class="required-star">*</span></label>
          <input type="text" class="form-control" id="full_name" name="full_name" value="<?= e($profile['full_name']) ?>" required minlength="2" maxlength="120" autocomplete="name">
        </div>
        <div class="col-md-6">
          <label class="form-label" for="email">Email address <span class="required-star">*</span></label>
          <input type="email" class="form-control" id="email" name="email" value="<?= e($profile['email']) ?>" required maxlength="190" autocomplete="email">
        </div>
        <div class="col-md-6">
          <label class="form-label" for="phone">Phone</label>
          <input type="tel" class="form-control" id="phone" name="phone" value="<?= e($profile['phone'] ?? '') ?>" maxlength="30" autocomplete="tel" placeholder="(555) 000-0000">
        </div>
        <div class="col-md-6">
          <label class="form-label" for="avatar">Profile photo <span class="text-muted fw-normal">(optional)</span></label>
          <input type="file" class="form-control" id="avatar" name="avatar" accept="image/jpeg,image/png,image/webp,image/gif">
          <div class="form-hint">JPG, PNG, WebP or GIF · up to 5 MB</div>
        </div>
      </div>
      <div class="form-actions"><button type="submit" class="btn btn-brand"><i class="bi bi-check2"></i> Save changes</button></div>
    </form>
  </div>

  <div class="stack">
    <div class="ff-form-card">
      <h2>Change password</h2>
      <p class="text-muted-ff mb-4" style="font-size:.86rem">Use at least 8 characters with a letter and a number.</p>
      <?php if ($pwErrors): ?><div class="ff-alert error"><i class="bi bi-exclamation-octagon-fill"></i><div><ul class="mb-0 ps-3"><?php foreach ($pwErrors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div></div><?php endif; ?>
      <form method="post" action="<?= e(url('profile.php')) ?>" class="needs-validation" novalidate>
        <?= csrf_field() ?><input type="hidden" name="action" value="change_password">
        <div class="mb-3">
          <label class="form-label" for="current_password">Current password</label>
          <div class="input-password-wrap"><input type="password" class="form-control" id="current_password" name="current_password" required autocomplete="current-password"><button type="button" class="password-toggle" data-toggle-password="current_password" aria-label="Show password"><i class="bi bi-eye"></i></button></div>
        </div>
        <div class="mb-3">
          <label class="form-label" for="new_password">New password</label>
          <div class="input-password-wrap"><input type="password" class="form-control" id="new_password" name="new_password" required minlength="8" autocomplete="new-password"><button type="button" class="password-toggle" data-toggle-password="new_password" aria-label="Show password"><i class="bi bi-eye"></i></button></div>
        </div>
        <div class="mb-3">
          <label class="form-label" for="confirm_password">Confirm new password</label>
          <div class="input-password-wrap"><input type="password" class="form-control" id="confirm_password" name="confirm_password" required minlength="8" autocomplete="new-password"><button type="button" class="password-toggle" data-toggle-password="confirm_password" aria-label="Show password"><i class="bi bi-eye"></i></button></div>
        </div>
        <button type="submit" class="btn btn-brand w-100"><i class="bi bi-shield-lock"></i> Update password</button>
      </form>
    </div>
    <div class="ff-card">
      <div class="ff-card-body">
        <dl class="meta-list">
          <div><dt>Account role</dt><dd><?= e(role_label($profile['role'])) ?></dd></div>
          <div><dt>Account status</dt><dd><span class="active-pill">Active</span></dd></div>
          <div><dt>Last sign-in</dt><dd><?= e(format_date($profile['last_login_at'], 'M j, Y · g:i A')) ?></dd></div>
          <div><dt>Member since</dt><dd><?= e(format_date($profile['created_at'], 'M j, Y')) ?></dd></div>
        </dl>
        <div class="notice-demo mt-3"><i class="bi bi-info-circle"></i> This is a demo workspace. Profile changes are saved to the local MySQL database.</div>
      </div>
    </div>
  </div>
</div>
<?php include __DIR__ . '/includes/app_footer.php'; ?>
