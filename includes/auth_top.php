<?php
/** Shared split-screen auth layout header. Expects $authTitle, $authHeading, $authCopy, $authImage. */
$authTitle = $authTitle ?? 'Welcome · FixFlow';
$authHeading = $authHeading ?? 'Property maintenance, without the chaos.';
$authCopy = $authCopy ?? 'One calm workspace for tenants, landlords and technicians.';
$authImage = $authImage ?? 'assets/images/hero-home.jpg';
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($authTitle) ?></title>
  <meta name="theme-color" content="#123D32">
  <link rel="icon" type="image/svg+xml" href="<?= e(asset('assets/images/favicon.svg')) ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&family=Fraunces:opsz,wght@9..144,400;9..144,500;9..144,600&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="<?= e(asset('assets/css/style.css')) ?>" rel="stylesheet">
  <link href="<?= e(asset('assets/css/responsive.css')) ?>" rel="stylesheet">
</head>
<body class="auth-body">
<div class="auth-shell">
  <section class="auth-visual" aria-label="About FixFlow">
    <img class="auth-visual-bg" src="<?= e(asset($authImage)) ?>" alt="">
    <?= brand_html(true, 'index.php') ?>
    <div class="auth-quote">
      <span class="quote-mark" aria-hidden="true">“</span>
      <h2><?= e($authHeading) ?></h2>
      <p><?= e($authCopy) ?></p>
      <div class="auth-points">
        <span><i class="bi bi-stars"></i> AI issue triage</span>
        <span><i class="bi bi-shield-check"></i> Secure by design</span>
        <span><i class="bi bi-graph-up-arrow"></i> Real-time visibility</span>
      </div>
    </div>
    <p class="mb-0" style="color:rgba(255,255,255,.48);font-size:.76rem">FixFlow · Property Maintenance, Simplified.</p>
  </section>
  <section class="auth-panel">
    <div class="auth-card">
      <a class="auth-back" href="<?= e(url('index.php')) ?>"><i class="bi bi-arrow-left"></i> Back to website</a>
      <?php render_flashes(); ?>
