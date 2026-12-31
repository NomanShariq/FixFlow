<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../includes/ai.php';
$user = require_role('admin');
$userId = (int) $user['id'];

$keys = ['platform_name', 'support_email', 'currency_symbol', 'maintenance_sla_hours', 'allow_public_registration'];
$form = [];
foreach ($keys as $key) { $form[$key] = setting($key, match ($key) { 'platform_name' => 'FixFlow', 'support_email' => 'support@fixflow.demo', 'currency_symbol' => '$', 'maintenance_sla_hours' => '24', default => '1' }); }

if (is_post()) {
    require_csrf();
    try {
        foreach ($keys as $key) { $form[$key] = post_str($key, ''); }
        $form['allow_public_registration'] = isset($_POST['allow_public_registration']) ? '1' : '0';
        $form['platform_name'] = trim($form['platform_name']);
        if (mb_strlen($form['platform_name']) < 2 || mb_strlen($form['platform_name']) > 60) { throw new RuntimeException('Platform name must be between 2 and 60 characters.'); }
        $form['support_email'] = strtolower(trim($form['support_email']));
        if (!filter_var($form['support_email'], FILTER_VALIDATE_EMAIL)) { throw new RuntimeException('Enter a valid support email address.'); }
        $form['currency_symbol'] = trim($form['currency_symbol']);
        if ($form['currency_symbol'] === '' || mb_strlen($form['currency_symbol']) > 4) { throw new RuntimeException('Currency symbol must be 1–4 characters (for example $, € or £).'); }
        if (!preg_match('/^\d+$/', $form['maintenance_sla_hours']) || (int) $form['maintenance_sla_hours'] < 1 || (int) $form['maintenance_sla_hours'] > 168) { throw new RuntimeException('Maintenance response target must be a whole number between 1 and 168 hours.'); }
        $pdo = db();
        $pdo->beginTransaction();
        $up = $pdo->prepare('INSERT INTO platform_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)');
        foreach ($keys as $key) { $up->execute([$key, $form[$key]]); }
        $pdo->commit();
        log_activity($userId, 'settings.updated', 'settings', null, $user['full_name'] . ' updated platform settings.');
        flash('success', 'Platform settings saved.');
    } catch (RuntimeException $e) {
        if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) { $pdo->rollBack(); }
        flash('error', $e->getMessage());
    } catch (Throwable $e) {
        if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) { $pdo->rollBack(); }
        error_log('Settings save failed: ' . $e->getMessage());
        flash('error', 'Settings could not be saved. Please try again.');
    }
    redirect('admin/settings.php');
}

$dbVersion = db()->query('SELECT VERSION()')->fetchColumn();
$ai = ai_public_mode();
$smtpConfigured = env('SMTP_HOST', '') !== '' || env('MAIL_ENABLED', '0') === '1';
$counts = db()->query("SELECT (SELECT COUNT(*) FROM activity_logs) AS logs, (SELECT COUNT(*) FROM notifications) AS notifications, (SELECT COUNT(*) FROM messages) AS messages, (SELECT COUNT(*) FROM maintenance_expenses) AS expenses")->fetch();

$pageTitle = 'Platform Settings · FixFlow';
$activePage = 'settings';
$topbarTitle = 'Settings';
include __DIR__ . '/../includes/app_header.php';
?>
<div class="page-head">
  <div><h1>Platform Settings</h1><p>Core settings for the FixFlow workspace. Currency, support email and registration changes apply immediately across the public website and every dashboard.</p></div>
  <div class="page-actions">
    <a href="<?= e(url('admin/activity.php')) ?>" class="btn btn-soft"><i class="bi bi-activity"></i> Activity log</a>
  </div>
</div>

<div class="detail-grid">
  <div class="ff-card">
    <div class="ff-card-head"><div><h2>Workspace settings</h2><p>These values are stored in the <code>platform_settings</code> database table.</p></div></div>
    <div class="ff-card-body">
      <form method="post" action="<?= e(url('admin/settings.php')) ?>" novalidate>
        <?= csrf_field() ?>
        <div class="form-grid-2">
          <div><label class="form-label" for="platform_name">Platform name</label><input type="text" class="form-control" id="platform_name" name="platform_name" value="<?= e($form['platform_name']) ?>" required minlength="2" maxlength="60"><div class="form-text">Shown in emails and page metadata.</div></div>
          <div><label class="form-label" for="support_email">Support email</label><input type="email" class="form-control" id="support_email" name="support_email" value="<?= e($form['support_email']) ?>" required maxlength="190"><div class="form-text">Displayed on the public contact page.</div></div>
          <div><label class="form-label" for="currency_symbol">Currency symbol</label><input type="text" class="form-control" id="currency_symbol" name="currency_symbol" value="<?= e($form['currency_symbol']) ?>" required maxlength="4"><div class="form-text">Used for expenses, budgets and reports. Demo values are sample amounts.</div></div>
          <div><label class="form-label" for="maintenance_sla_hours">Response target (hours)</label><input type="number" class="form-control" id="maintenance_sla_hours" name="maintenance_sla_hours" value="<?= e($form['maintenance_sla_hours']) ?>" required min="1" max="168"><div class="form-text">Internal target for responding to a new request (1–168 hours).</div></div>
        </div>
        <div class="mt-4 p-3 rounded-3" style="background:#fcfbf8;border:1px solid var(--border)">
          <div class="form-check form-switch mb-0">
            <input class="form-check-input" type="checkbox" role="switch" id="allow_public_registration" name="allow_public_registration" value="1" <?= $form['allow_public_registration'] === '1' ? 'checked' : '' ?>>
            <label class="form-check-label" for="allow_public_registration"><strong style="font-size:.86rem;color:var(--navy)">Allow public registration</strong><br><small class="text-muted-ff">When off, the public Register page is closed. Administrators can still create accounts from User Management.</small></label>
          </div>
        </div>
        <div class="form-actions"><button type="submit" class="btn btn-brand"><i class="bi bi-check2-circle"></i> Save settings</button><a href="<?= e(url('admin/settings.php')) ?>" class="btn btn-soft">Cancel</a></div>
      </form>
    </div>
  </div>

  <div class="stack">
    <div class="ff-card">
      <div class="ff-card-head"><div><h2>System status</h2><p>Read-only environment information.</p></div></div>
      <div class="ff-card-body">
        <dl class="meta-list">
          <div><dt>Application</dt><dd>FixFlow <?= e(APP_VERSION) ?></dd></div>
          <div><dt>PHP version</dt><dd><?= e(PHP_VERSION) ?></dd></div>
          <div><dt>Database</dt><dd>MySQL <?= e($dbVersion) ?></dd></div>
          <div><dt>Upload limit</dt><dd><?= e(number_format(MAX_UPLOAD_BYTES / 1048576, 0)) ?> MB per image</dd></div>
          <div><dt>AI assistant</dt><dd><span class="ai-mode-badge <?= $ai['mode'] === 'ai' ? 'ai' : '' ?>"><i class="bi <?= $ai['mode'] === 'ai' ? 'bi-stars' : 'bi-cpu' ?>"></i><?= e($ai['label']) ?></span><br><span class="fw-normal text-muted-ff" style="font-size:.74rem"><?= e($ai['message']) ?></span></dd></div>
          <div><dt>Email (SMTP)</dt><dd><span class="active-pill<?= $smtpConfigured ? '' : ' inactive' ?>"><?= $smtpConfigured ? 'Configured' : 'Not configured' ?></span><br><span class="fw-normal text-muted-ff" style="font-size:.74rem"><?= $smtpConfigured ? 'In-app notifications are mirrored by email.' : 'In-app notifications work normally. Set SMTP values in .env to send email.' ?></span></dd></div>
        </dl>
      </div>
    </div>

    <div class="ff-card">
      <div class="ff-card-head"><div><h2>Stored data</h2><p>Current record totals in the demo workspace.</p></div></div>
      <div class="ff-card-body">
        <div class="row g-3">
          <div class="col-6"><div class="p-3 rounded-3" style="background:#fcfbf8;border:1px solid var(--border)"><small class="text-muted-ff d-block" style="font-size:.7rem;font-weight:800;text-transform:uppercase;letter-spacing:.08em">Activity events</small><strong style="font-size:1.25rem;color:var(--navy)"><?= (int) $counts['logs'] ?></strong></div></div>
          <div class="col-6"><div class="p-3 rounded-3" style="background:#fcfbf8;border:1px solid var(--border)"><small class="text-muted-ff d-block" style="font-size:.7rem;font-weight:800;text-transform:uppercase;letter-spacing:.08em">Notifications</small><strong style="font-size:1.25rem;color:var(--navy)"><?= (int) $counts['notifications'] ?></strong></div></div>
          <div class="col-6"><div class="p-3 rounded-3" style="background:#fcfbf8;border:1px solid var(--border)"><small class="text-muted-ff d-block" style="font-size:.7rem;font-weight:800;text-transform:uppercase;letter-spacing:.08em">Messages</small><strong style="font-size:1.25rem;color:var(--navy)"><?= (int) $counts['messages'] ?></strong></div></div>
          <div class="col-6"><div class="p-3 rounded-3" style="background:#fcfbf8;border:1px solid var(--border)"><small class="text-muted-ff d-block" style="font-size:.7rem;font-weight:800;text-transform:uppercase;letter-spacing:.08em">Expenses</small><strong style="font-size:1.25rem;color:var(--navy)"><?= (int) $counts['expenses'] ?></strong></div></div>
        </div>
      </div>
    </div>

    <div class="info-strip mb-0"><i class="bi bi-shield-lock"></i><span>AI keys, database passwords and SMTP credentials live only in the server-side <code>.env</code> file. They are never stored in the database or sent to the browser.</span></div>
  </div>
</div>
<?php include __DIR__ . '/../includes/app_footer.php'; ?>
