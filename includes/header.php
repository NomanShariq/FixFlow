<?php
/** Public marketing site header. Expects optional $pageTitle, $metaDescription, $activePage. */
$pageTitle = $pageTitle ?? 'FixFlow — Property Maintenance, Simplified.';
$metaDescription = $metaDescription ?? 'FixFlow helps landlords, tenants and technicians manage property maintenance from one intelligent platform.';
$activePage = $activePage ?? '';
$user = current_user();
$navItems = [
    'home' => ['index.php', 'Home'],
    'features' => ['features.php', 'Features'],
    'how-it-works' => ['how-it-works.php', 'How It Works'],
    'pricing' => ['pricing.php', 'Pricing'],
    'about' => ['about.php', 'About'],
    'contact' => ['contact.php', 'Contact'],
];
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($pageTitle) ?></title>
  <meta name="description" content="<?= e($metaDescription) ?>">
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
<body class="public-body">
<a class="skip-link" href="#main">Skip to content</a>
<header class="site-header">
  <nav class="navbar navbar-expand-lg" aria-label="Main navigation">
    <div class="container">
      <?= brand_html(false, 'index.php') ?>
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#publicNav" aria-controls="publicNav" aria-expanded="false" aria-label="Toggle navigation"><i class="bi bi-list fs-4"></i></button>
      <div class="collapse navbar-collapse" id="publicNav">
        <ul class="navbar-nav mx-auto align-items-lg-center">
          <?php foreach ($navItems as $key => [$href, $label]): ?>
            <li class="nav-item"><a class="nav-link<?= $activePage === $key ? ' active' : '' ?>" href="<?= e(url($href)) ?>"<?= $activePage === $key ? ' aria-current="page"' : '' ?>><?= e($label) ?></a></li>
          <?php endforeach; ?>
        </ul>
        <div class="nav-actions d-none d-lg-flex">
          <?php if ($user): ?>
            <a class="btn btn-brand" href="<?= e(dashboard_url($user['role'])) ?>"><i class="bi bi-grid-1x2"></i> Open Dashboard</a>
          <?php else: ?>
            <a class="nav-login" href="<?= e(url('login.php')) ?>">Log in</a>
            <a class="btn btn-brand" href="<?= e(url('register.php')) ?>">Get Started <i class="bi bi-arrow-up-right"></i></a>
          <?php endif; ?>
        </div>
        <div class="mobile-nav-actions">
          <?php if ($user): ?>
            <a class="btn btn-brand" href="<?= e(dashboard_url($user['role'])) ?>">Open Dashboard</a>
          <?php else: ?>
            <a class="btn btn-outline-brand" href="<?= e(url('login.php')) ?>">Log in</a>
            <a class="btn btn-brand" href="<?= e(url('register.php')) ?>">Get Started <i class="bi bi-arrow-up-right"></i></a>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </nav>
</header>
<main id="main">
