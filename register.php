<?php
require_once __DIR__ . '/config/app.php';
require_guest();

if (setting('allow_public_registration', '1') !== '1') {
    abort_page(403, 'Registration is closed', 'New public registrations are currently closed. Please contact the FixFlow administrator or sign in with an existing account.');
}

$allowedRoles = ['tenant' => 'Tenant', 'landlord' => 'Landlord', 'technician' => 'Technician'];
$errors = [];
$form = [
    'full_name' => '',
    'email' => '',
    'phone' => '',
    'role' => get_str('role', 'tenant'),
];
if (!isset($allowedRoles[$form['role']])) {
    $form['role'] = 'tenant';
}

if (is_post()) {
    require_csrf();
    foreach (array_keys($form) as $field) {
        $form[$field] = post_str($field);
    }
    $password = (string) ($_POST['password'] ?? '');
    $confirm = (string) ($_POST['confirm_password'] ?? '');

    if (mb_strlen($form['full_name']) < 2 || mb_strlen($form['full_name']) > 120) {
        $errors['full_name'] = 'Enter your full name (2–120 characters).';
    }
    $form['email'] = strtolower($form['email']);
    if (!filter_var($form['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($form['email']) > 190) {
        $errors['email'] = 'Enter a valid email address.';
    }
    if ($form['phone'] !== '' && !preg_match('/^[0-9+()\-.\s]{7,30}$/', $form['phone'])) {
        $errors['phone'] = 'Enter a valid phone number or leave it blank.';
    }
    if (!isset($allowedRoles[$form['role']])) {
        $errors['role'] = 'Choose tenant, landlord or technician.';
    }
    if (strlen($password) < 8 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/[0-9]/', $password)) {
        $errors['password'] = 'Use at least 8 characters with at least one letter and one number.';
    }
    if ($password !== $confirm) {
        $errors['confirm_password'] = 'The passwords do not match.';
    }
    if (empty($_POST['terms'])) {
        $errors['terms'] = 'Please accept the terms to create an account.';
    }

    if (!$errors) {
        $check = db()->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $check->execute([$form['email']]);
        if ($check->fetch()) {
            $errors['email'] = 'An account already exists with this email address. Try signing in instead.';
        }
    }

    if (!$errors) {
        try {
            $stmt = db()->prepare('INSERT INTO users (full_name, email, phone, password_hash, role) VALUES (?, ?, ?, ?, ?)');
            $stmt->execute([
                $form['full_name'],
                $form['email'],
                $form['phone'] !== '' ? $form['phone'] : null,
                password_hash($password, PASSWORD_DEFAULT),
                $form['role'],
            ]);
            $userId = (int) db()->lastInsertId();
            log_activity($userId, 'auth.register', 'user', $userId, $form['full_name'] . ' created a ' . $form['role'] . ' account.');
            $login = login_attempt($form['email'], $password);
            if ($login['ok']) {
                flash('success', 'Welcome to FixFlow, ' . explode(' ', $form['full_name'])[0] . '. Your ' . $form['role'] . ' account is ready.');
                redirect(dashboard_url($login['user']['role']));
            }
            flash('success', 'Your account was created. Please sign in.');
            redirect('login.php');
        } catch (PDOException $e) {
            error_log('Registration failed: ' . $e->getMessage());
            $errors['general'] = 'We could not create your account right now. Please try again.';
        }
    }
}

$authTitle = 'Create account · FixFlow';
$authHeading = 'Join a better way to care for properties.';
$authCopy = 'Create your role-based workspace and start with a clear, connected maintenance process.';
$authImage = 'assets/images/property-townhome.jpg';
include __DIR__ . '/includes/auth_top.php';
?>
<h1>Create your account.</h1>
<p class="auth-sub">Choose how you will use FixFlow. You can update your profile later.</p>
<?php if (!empty($errors['general'])): ?><div class="ff-alert error" role="alert"><i class="bi bi-exclamation-octagon-fill"></i><div><?= e($errors['general']) ?></div></div><?php endif; ?>
<form method="post" action="<?= e(url('register.php')) ?>" class="needs-validation" novalidate>
  <?= csrf_field() ?>
  <div class="mb-3">
    <label class="form-label d-block">I am registering as <span class="required-star">*</span></label>
    <div class="row g-2">
      <?php foreach ($allowedRoles as $value => $label): ?>
        <div class="col-4">
          <input type="radio" class="btn-check" name="role" id="role_<?= e($value) ?>" value="<?= e($value) ?>" <?= $form['role'] === $value ? 'checked' : '' ?> required>
          <label class="btn btn-outline-brand w-100 btn-sm py-2<?= $form['role'] === $value ? ' active' : '' ?>" for="role_<?= e($value) ?>" style="<?= $form['role'] === $value ? 'background:var(--emerald);color:#fff;border-color:var(--emerald)' : '' ?>">
            <i class="bi <?= $value === 'tenant' ? 'bi-house-heart' : ($value === 'landlord' ? 'bi-buildings' : 'bi-tools') ?> d-block mb-1"></i><?= e($label) ?>
          </label>
        </div>
      <?php endforeach; ?>
    </div>
    <?php if (isset($errors['role'])): ?><div class="form-error"><?= e($errors['role']) ?></div><?php endif; ?>
  </div>
  <div class="row g-3">
    <div class="col-12">
      <label for="full_name" class="form-label">Full name <span class="required-star">*</span></label>
      <input type="text" class="form-control<?= isset($errors['full_name']) ? ' is-invalid' : '' ?>" id="full_name" name="full_name" value="<?= e($form['full_name']) ?>" required minlength="2" maxlength="120" autocomplete="name" placeholder="e.g. Jordan Lee">
      <?php if (isset($errors['full_name'])): ?><div class="form-error"><?= e($errors['full_name']) ?></div><?php endif; ?>
    </div>
    <div class="col-md-6">
      <label for="email" class="form-label">Email address <span class="required-star">*</span></label>
      <input type="email" class="form-control<?= isset($errors['email']) ? ' is-invalid' : '' ?>" id="email" name="email" value="<?= e($form['email']) ?>" required maxlength="190" autocomplete="email" placeholder="you@example.com">
      <?php if (isset($errors['email'])): ?><div class="form-error"><?= e($errors['email']) ?></div><?php endif; ?>
    </div>
    <div class="col-md-6">
      <label for="phone" class="form-label">Phone <span class="text-muted fw-normal">(optional)</span></label>
      <input type="tel" class="form-control<?= isset($errors['phone']) ? ' is-invalid' : '' ?>" id="phone" name="phone" value="<?= e($form['phone']) ?>" maxlength="30" autocomplete="tel" placeholder="(555) 000-0000">
      <?php if (isset($errors['phone'])): ?><div class="form-error"><?= e($errors['phone']) ?></div><?php endif; ?>
    </div>
    <div class="col-md-6">
      <label for="password" class="form-label">Password <span class="required-star">*</span></label>
      <div class="input-password-wrap">
        <input type="password" class="form-control<?= isset($errors['password']) ? ' is-invalid' : '' ?>" id="password" name="password" required minlength="8" autocomplete="new-password" placeholder="At least 8 characters">
        <button type="button" class="password-toggle" data-toggle-password="password" aria-label="Show password"><i class="bi bi-eye"></i></button>
      </div>
      <?php if (isset($errors['password'])): ?><div class="form-error"><?= e($errors['password']) ?></div><?php else: ?><div class="form-hint">Use 8+ characters with a letter and a number.</div><?php endif; ?>
    </div>
    <div class="col-md-6">
      <label for="confirm_password" class="form-label">Confirm password <span class="required-star">*</span></label>
      <div class="input-password-wrap">
        <input type="password" class="form-control<?= isset($errors['confirm_password']) ? ' is-invalid' : '' ?>" id="confirm_password" name="confirm_password" required minlength="8" autocomplete="new-password" placeholder="Repeat your password">
        <button type="button" class="password-toggle" data-toggle-password="confirm_password" aria-label="Show password"><i class="bi bi-eye"></i></button>
      </div>
      <?php if (isset($errors['confirm_password'])): ?><div class="form-error"><?= e($errors['confirm_password']) ?></div><?php endif; ?>
    </div>
    <div class="col-12">
      <div class="form-check">
        <input class="form-check-input" type="checkbox" id="terms" name="terms" value="1" required>
        <label class="form-check-label small text-muted-ff" for="terms">I agree to use FixFlow responsibly and understand this is a demonstration product with sample data.</label>
        <?php if (isset($errors['terms'])): ?><div class="form-error"><?= e($errors['terms']) ?></div><?php endif; ?>
      </div>
    </div>
  </div>
  <button type="submit" class="btn btn-brand btn-lg w-100 mt-4">Create my account <i class="bi bi-arrow-right"></i></button>
</form>
<p class="auth-footer-link">Already have an account? <a href="<?= e(url('login.php')) ?>">Sign in</a></p>
<?php include __DIR__ . '/includes/auth_bottom.php'; ?>
