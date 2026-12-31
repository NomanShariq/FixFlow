<?php
/** Authenticated application shell header. Expects $pageTitle, $activePage, $topbarTitle (optional). */
$user = $user ?? require_login();
$pageTitle = $pageTitle ?? 'Dashboard · FixFlow';
$activePage = $activePage ?? '';
$topbarTitle = $topbarTitle ?? ($pageTitle ? preg_replace('/\s*[·—|-].*$/', '', $pageTitle) : 'Dashboard');
$topbarCrumb = $topbarCrumb ?? role_label($user['role']) . ' workspace';
$useCharts = $useCharts ?? false;
$pageScripts = $pageScripts ?? [];
$inlineScript = $inlineScript ?? '';
$unreadCount = unread_notification_count((int) $user['id']);
$notifStmt = db()->prepare('SELECT id, type, title, body, link, read_at, created_at FROM notifications WHERE user_id = ? ORDER BY created_at DESC, id DESC LIMIT 6');
$notifStmt->execute([(int) $user['id']]);
$topNotifs = $notifStmt->fetchAll();
$notifIcons = ['new_request' => 'bi-inbox', 'request_update' => 'bi-arrow-repeat', 'assignment' => 'bi-person-check', 'repair_started' => 'bi-tools', 'completed' => 'bi-patch-check', 'message' => 'bi-chat-dots', 'rejected' => 'bi-x-circle', 'system' => 'bi-bell'];
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($pageTitle) ?></title>
  <meta name="theme-color" content="#123D32">
  <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
  <meta name="app-base" content="<?= e(BASE_URL) ?>">
  <link rel="icon" type="image/svg+xml" href="<?= e(asset('assets/images/favicon.svg')) ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&family=Fraunces:opsz,wght@9..144,400;9..144,500;9..144,600&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="<?= e(asset('assets/css/style.css')) ?>" rel="stylesheet">
  <link href="<?= e(asset('assets/css/dashboard.css')) ?>" rel="stylesheet">
  <link href="<?= e(asset('assets/css/responsive.css')) ?>" rel="stylesheet">
</head>
<body class="app-body">
<a class="skip-link" href="#appContent">Skip to content</a>
<?php include __DIR__ . '/sidebar.php'; ?>
<div class="app-main">
  <header class="app-topbar">
    <div class="topbar-left">
      <button type="button" class="topbar-toggle" data-sidebar-toggle aria-label="Open navigation"><i class="bi bi-list"></i></button>
      <div class="topbar-crumb">
        <small><?= e($topbarCrumb) ?></small>
        <strong><?= e($topbarTitle) ?></strong>
      </div>
    </div>
    <div class="topbar-right">
      <div class="dropdown">
        <button class="topbar-icon-btn" type="button" id="notifBell" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false" aria-label="Notifications">
          <i class="bi bi-bell"></i>
          <span class="notif-dot<?= $unreadCount > 0 ? '' : ' hidden' ?>" id="notifCount"><?= $unreadCount > 99 ? '99+' : (int) $unreadCount ?></span>
        </button>
        <div class="dropdown-menu dropdown-menu-end notif-menu" aria-labelledby="notifBell">
          <div class="notif-head">
            <strong>Notifications</strong>
            <button type="button" id="notifMarkAll">Mark all as read</button>
          </div>
          <div class="notif-list" id="notifList">
            <?php if (!$topNotifs): ?>
              <div class="notif-empty"><i class="bi bi-bell-slash"></i>No notifications yet. We will let you know when something happens.</div>
            <?php else: foreach ($topNotifs as $n): ?>
              <a class="notif-item<?= $n['read_at'] ? '' : ' unread' ?>" href="<?= e($n['link'] ? url($n['link']) : '#') ?>" data-notif-id="<?= (int) $n['id'] ?>">
                <span class="notif-icon"><i class="bi <?= e($notifIcons[$n['type']] ?? 'bi-bell') ?>"></i></span>
                <span><strong><?= e($n['title']) ?></strong><p><?= e($n['body']) ?></p><small><?= e(time_ago($n['created_at'])) ?></small></span>
              </a>
            <?php endforeach; endif; ?>
          </div>
          <div class="notif-foot"><a href="<?= e(url('notifications.php')) ?>">View all notifications <i class="bi bi-arrow-right"></i></a></div>
        </div>
      </div>
      <div class="dropdown">
        <button class="topbar-profile" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Account menu">
          <span class="user-avatar"><?php if ($user['avatar']): ?><img src="<?= e(asset($user['avatar'])) ?>" alt=""><?php else: ?><?= e(initials($user['full_name'])) ?><?php endif; ?></span>
          <span class="profile-name"><?= e($user['full_name']) ?></span>
          <i class="bi bi-chevron-down small text-muted"></i>
        </button>
        <div class="dropdown-menu dropdown-menu-end">
          <div class="dropdown-header"><?= e(role_label($user['role'])) ?> account</div>
          <a class="dropdown-item" href="<?= e(url('profile.php')) ?>"><i class="bi bi-person"></i> My profile</a>
          <a class="dropdown-item" href="<?= e(dashboard_url($user['role'])) ?>"><i class="bi bi-grid-1x2"></i> Dashboard</a>
          <a class="dropdown-item" href="<?= e(url('notifications.php')) ?>"><i class="bi bi-bell"></i> Notifications <?php if ($unreadCount > 0): ?><span class="badge rounded-pill text-bg-danger ms-auto"><?= (int) $unreadCount ?></span><?php endif; ?></a>
          <div class="dropdown-divider"></div>
          <form method="post" action="<?= e(url('logout.php')) ?>">
            <?= csrf_field() ?>
            <button class="dropdown-item" type="submit"><i class="bi bi-box-arrow-right"></i> Sign out</button>
          </form>
        </div>
      </div>
    </div>
  </header>
  <div class="app-content" id="appContent">
    <?php render_flashes(); ?>
