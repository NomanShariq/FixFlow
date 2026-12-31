<?php
/** Role-aware dashboard sidebar. Expects $user and $activePage. */
$role = $user['role'];
$userId = (int) $user['id'];

$unreadMessages = 0;
try {
    $stmt = db()->prepare('SELECT COUNT(*) FROM messages WHERE receiver_id = ? AND read_at IS NULL');
    $stmt->execute([$userId]);
    $unreadMessages = (int) $stmt->fetchColumn();
} catch (Throwable $e) {
    $unreadMessages = 0;
}

$sideCounts = ['open' => 0, 'jobs' => 0];
if ($role === 'tenant') {
    $stmt = db()->prepare("SELECT COUNT(*) FROM maintenance_requests WHERE tenant_id = ? AND status NOT IN ('completed','rejected')");
    $stmt->execute([$userId]);
    $sideCounts['open'] = (int) $stmt->fetchColumn();
} elseif ($role === 'landlord') {
    $stmt = db()->prepare("SELECT COUNT(*) FROM maintenance_requests r JOIN properties p ON p.id = r.property_id WHERE p.landlord_id = ? AND r.status NOT IN ('completed','rejected')");
    $stmt->execute([$userId]);
    $sideCounts['open'] = (int) $stmt->fetchColumn();
} elseif ($role === 'technician') {
    $stmt = db()->prepare("SELECT COUNT(*) FROM technician_assignments WHERE technician_id = ? AND status IN ('assigned','accepted','in_progress')");
    $stmt->execute([$userId]);
    $sideCounts['jobs'] = (int) $stmt->fetchColumn();
}

$workspace = match ($role) {
    'tenant' => ['Tenant workspace', 'bi-house-door'],
    'landlord' => ['Landlord workspace', 'bi-buildings'],
    'technician' => ['Technician workspace', 'bi-tools'],
    default => ['Platform control', 'bi-shield-check'],
};

$groups = [];
if ($role === 'tenant') {
    $groups = [
        'Workspace' => [
            ['tenant/dashboard.php', 'dashboard', 'Overview', 'bi-grid-1x2', 0],
            ['tenant/request-new.php', 'new-request', 'New Request', 'bi-plus-circle', 0],
            ['tenant/requests.php', 'requests', 'My Requests', 'bi-clipboard2-pulse', $sideCounts['open']],
        ],
        'Connect' => [
            ['messages.php', 'messages', 'Messages', 'bi-chat-dots', $unreadMessages],
            ['notifications.php', 'notifications', 'Notifications', 'bi-bell', 0],
            ['profile.php', 'profile', 'Profile', 'bi-person', 0],
        ],
    ];
} elseif ($role === 'landlord') {
    $groups = [
        'Workspace' => [
            ['landlord/dashboard.php', 'dashboard', 'Overview', 'bi-grid-1x2', 0],
            ['landlord/properties.php', 'properties', 'Properties', 'bi-buildings', 0],
            ['landlord/requests.php', 'requests', 'Maintenance', 'bi-clipboard2-pulse', $sideCounts['open']],
            ['landlord/expenses.php', 'expenses', 'Expenses', 'bi-receipt', 0],
            ['landlord/analytics.php', 'analytics', 'Analytics', 'bi-bar-chart-line', 0],
        ],
        'Connect' => [
            ['messages.php', 'messages', 'Messages', 'bi-chat-dots', $unreadMessages],
            ['notifications.php', 'notifications', 'Notifications', 'bi-bell', 0],
            ['profile.php', 'profile', 'Profile', 'bi-person', 0],
        ],
    ];
} elseif ($role === 'technician') {
    $groups = [
        'Workspace' => [
            ['technician/dashboard.php', 'dashboard', 'Overview', 'bi-grid-1x2', 0],
            ['technician/jobs.php', 'jobs', 'My Jobs', 'bi-wrench-adjustable', $sideCounts['jobs']],
        ],
        'Connect' => [
            ['messages.php', 'messages', 'Messages', 'bi-chat-dots', $unreadMessages],
            ['notifications.php', 'notifications', 'Notifications', 'bi-bell', 0],
            ['profile.php', 'profile', 'Profile', 'bi-person', 0],
        ],
    ];
} else {
    $groups = [
        'Platform' => [
            ['admin/dashboard.php', 'dashboard', 'Overview', 'bi-grid-1x2', 0],
            ['admin/users.php', 'users', 'Users', 'bi-people', 0],
            ['admin/properties.php', 'properties', 'Properties', 'bi-buildings', 0],
            ['admin/requests.php', 'requests', 'Requests', 'bi-clipboard2-pulse', 0],
            ['admin/analytics.php', 'analytics', 'Analytics', 'bi-bar-chart-line', 0],
        ],
        'Operations' => [
            ['admin/categories.php', 'categories', 'Categories', 'bi-tags', 0],
            ['admin/inbox.php', 'inbox', 'Contact Inbox', 'bi-envelope', 0],
            ['admin/activity.php', 'activity', 'Activity Log', 'bi-activity', 0],
            ['admin/settings.php', 'settings', 'Settings', 'bi-sliders', 0],
        ],
        'Account' => [
            ['notifications.php', 'notifications', 'Notifications', 'bi-bell', 0],
            ['profile.php', 'profile', 'Profile', 'bi-person', 0],
        ],
    ];
}
?>
<aside class="app-sidebar" id="appSidebar" aria-label="Dashboard navigation">
  <div class="sidebar-brand">
    <?= brand_html(true, dashboard_url($role)) ?>
    <button type="button" class="sidebar-close" data-sidebar-toggle aria-label="Close navigation"><i class="bi bi-x-lg"></i></button>
  </div>
  <div class="sidebar-workspace">
    <i class="bi <?= e($workspace[1]) ?>"></i>
    <div>
      <small>Demo workspace</small>
      <strong><?= e($workspace[0]) ?></strong>
    </div>
  </div>
  <nav class="sidebar-nav">
    <?php foreach ($groups as $label => $links): ?>
      <div class="sidebar-label"><?= e($label) ?></div>
      <?php foreach ($links as [$href, $key, $text, $icon, $count]): ?>
        <a class="sidebar-link<?= $activePage === $key ? ' active' : '' ?>" href="<?= e(url($href)) ?>"<?= $activePage === $key ? ' aria-current="page"' : '' ?>>
          <i class="bi <?= e($icon) ?>"></i><span><?= e($text) ?></span>
          <?php if ($key === 'messages'): ?><span class="side-count" id="sidebarMsgCount"<?= $count > 0 ? '' : ' hidden' ?>><?= (int) $count ?></span><?php elseif ($count > 0): ?><span class="side-count"><?= (int) $count ?></span><?php endif; ?>
        </a>
      <?php endforeach; ?>
    <?php endforeach; ?>
  </nav>
  <div class="sidebar-foot">
    <div class="sidebar-help">
      <i class="bi bi-info-circle"></i>
      <span>Demo workspace with sample records for demonstration. AI falls back to demo rules when no key is set.</span>
    </div>
  </div>
</aside>
<div class="sidebar-overlay" id="sidebarOverlay"></div>
