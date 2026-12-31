<?php
require_once __DIR__ . '/config/app.php';
require_guest();

$email = '';
$error = '';
if (is_post()) {
    require_csrf();
    $email = strtolower(post_str('email'));
    $password = (string) ($_POST['password'] ?? '');
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
        $error = 'Enter your email address and password.';
    } else {
        $result = login_attempt($email, $password);
        if ($result['ok']) {
            flash('success', 'Welcome back, ' . explode(' ', $result['user']['full_name'])[0] . '. You are signed in.');
            redirect(dashboard_url($result['user']['role']));
        }
        $error = $result['message'];
    }
}

$authTitle = 'Sign in · FixFlow';
$authHeading = 'Welcome back to a calmer maintenance day.';
$authCopy = 'Pick up every request, conversation and repair exactly where you left it.';
$authImage = 'assets/images/property-interior.jpg';
include __DIR__ . '/includes/auth_top.php';
?>
<h1>Welcome back.</h1>
<p class="auth-sub">Sign in to open your FixFlow workspace.</p>
<?php if ($error): ?><div class="ff-alert error" role="alert"><i class="bi bi-exclamation-octagon-fill"></i><div><?= e($error) ?></div></div><?php endif; ?>
<form method="post" action="<?= e(url('login.php')) ?>" class="needs-validation" novalidate>
  <?= csrf_field() ?>
  <div class="mb-3">
    <label for="email" class="form-label">Email address</label>
    <input type="email" class="form-control" id="email" name="email" value="<?= e($email) ?>" placeholder="you@example.com" required autocomplete="email" autofocus>
    <div class="invalid-feedback">Enter a valid email address.</div>
  </div>
  <div class="mb-2">
    <div class="d-flex align-items-center justify-content-between">
      <label for="password" class="form-label">Password</label>
      <span class="form-hint mt-0">Demo password: <code>DemoPass123!</code></span>
    </div>
    <div class="input-password-wrap">
      <input type="password" class="form-control" id="password" name="password" placeholder="Enter your password" required autocomplete="current-password">
      <button type="button" class="password-toggle" data-toggle-password="password" aria-label="Show password"><i class="bi bi-eye"></i></button>
    </div>
    <div class="invalid-feedback">Enter your password.</div>
  </div>
  <button type="submit" class="btn btn-brand btn-lg w-100 mt-3">Sign in <i class="bi bi-arrow-right"></i></button>
</form>

<div class="demo-accounts">
  <div class="demo-accounts-head"><strong><i class="bi bi-lightning-charge-fill me-1"></i> Demo accounts</strong><span>Click to fill · sample data</span></div>
  <div class="demo-grid">
    <button type="button" class="demo-fill" data-demo-email="tenant@fixflow.demo"><i class="bi bi-house-heart"></i><span>Tenant<small>Emma Collins</small></span></button>
    <button type="button" class="demo-fill" data-demo-email="landlord@fixflow.demo"><i class="bi bi-buildings"></i><span>Landlord<small>Sarah Mitchell</small></span></button>
    <button type="button" class="demo-fill" data-demo-email="marcus@fixflow.demo"><i class="bi bi-tools"></i><span>Technician<small>Marcus Rivera</small></span></button>
    <button type="button" class="demo-fill" data-demo-email="admin@fixflow.demo"><i class="bi bi-shield-check"></i><span>Admin<small>Avery Morgan</small></span></button>
  </div>
  <p class="form-hint mb-0 mt-2">All demo accounts use the password <code>DemoPass123!</code>. Data is sample demonstration content.</p>
</div>
<p class="auth-footer-link">New to FixFlow? <a href="<?= e(url('register.php')) ?>">Create an account</a></p>
<?php include __DIR__ . '/includes/auth_bottom.php'; ?>
