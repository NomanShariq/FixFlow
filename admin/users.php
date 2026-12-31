<?php
require_once __DIR__ . '/../config/app.php';
$user = require_role('admin');
$userId = (int) $user['id'];

if (is_post()) {
    require_csrf();
    $action = post_str('action');
    try {
        if ($action === 'toggle_status') {
            $targetId = (int) post_str('user_id', '0');
            $stmt = db()->prepare('SELECT id, full_name, role, status FROM users WHERE id = ?');
            $stmt->execute([$targetId]);
            $target = $stmt->fetch();
            if (!$target) { throw new RuntimeException('User not found.'); }
            if ($targetId === $userId) { throw new RuntimeException('You cannot deactivate your own administrator account.'); }
            $newStatus = $target['status'] === 'active' ? 'inactive' : 'active';
            if ($newStatus === 'inactive' && $target['role'] === 'admin') {
                $activeAdmins = (int) db()->query("SELECT COUNT(*) FROM users WHERE role = 'admin' AND status = 'active'")->fetchColumn();
                if ($activeAdmins <= 1) { throw new RuntimeException('At least one active administrator account is required.'); }
            }
            db()->prepare('UPDATE users SET status = ? WHERE id = ?')->execute([$newStatus, $targetId]);
            log_activity($userId, 'user.' . ($newStatus === 'active' ? 'activated' : 'deactivated'), 'user', $targetId, $user['full_name'] . ' ' . ($newStatus === 'active' ? 'activated' : 'deactivated') . ' the account of ' . $target['full_name'] . '.');
            if ($newStatus === 'active') {
                notify_user($targetId, 'system', 'Your account was reactivated', 'Your FixFlow account is active again. You can sign in and continue using the platform.', dashboard_url($target['role']));
            }
            flash('success', $target['full_name'] . ' is now ' . ($newStatus === 'active' ? 'active' : 'inactive') . '.');
        } elseif ($action === 'create_user') {
            $fullName = post_str('full_name');
            $email = strtolower(post_str('email'));
            $phone = post_str('phone');
            $role = post_str('role', 'tenant');
            $password = (string) ($_POST['password'] ?? '');
            if (mb_strlen($fullName) < 2 || mb_strlen($fullName) > 120) { throw new RuntimeException('Enter a full name between 2 and 120 characters.'); }
            if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190) { throw new RuntimeException('Enter a valid email address.'); }
            if ($phone !== '' && mb_strlen($phone) > 30) { throw new RuntimeException('Phone number must be under 30 characters.'); }
            if (!in_array($role, ['tenant', 'landlord', 'technician', 'admin'], true)) { throw new RuntimeException('Choose a valid role.'); }
            if (strlen($password) < 8 || strlen($password) > 100) { throw new RuntimeException('The temporary password must be between 8 and 100 characters.'); }
            $dup = db()->prepare('SELECT id FROM users WHERE email = ?');
            $dup->execute([$email]);
            if ($dup->fetch()) { throw new RuntimeException('An account with this email already exists.'); }
            db()->prepare('INSERT INTO users (full_name, email, phone, password_hash, role, status) VALUES (?, ?, ?, ?, ?, \'active\')')->execute([$fullName, $email, $phone !== '' ? $phone : null, password_hash($password, PASSWORD_DEFAULT), $role]);
            $newId = (int) db()->lastInsertId();
            notify_user($newId, 'system', 'Welcome to FixFlow', 'An administrator created your account as ' . role_label($role) . '. Update your password from your profile after your first sign-in.', dashboard_url($role));
            log_activity($userId, 'user.created', 'user', $newId, $user['full_name'] . ' created a ' . $role . ' account for ' . $fullName . '.');
            flash('success', $fullName . ' was added as ' . role_label($role) . '. Share the temporary password securely.');
            redirect('admin/users.php?highlight=' . $newId);
        } else {
            throw new RuntimeException('Unknown user action.');
        }
    } catch (RuntimeException $e) {
        flash('error', $e->getMessage());
        if ($action === 'create_user') { redirect('admin/users.php?add=1'); }
    } catch (Throwable $e) {
        error_log('Admin user action failed: ' . $e->getMessage());
        flash('error', 'The action could not be completed. Please try again.');
    }
    redirect('admin/users.php');
}

$q = get_str('q');
$roleFilter = get_str('role');
$statusFilter = get_str('status');
$sort = get_str('sort', 'newest');
$rolesList = ['tenant', 'landlord', 'technician', 'admin'];
if (!in_array($roleFilter, $rolesList, true)) { $roleFilter = ''; }
if (!in_array($statusFilter, ['active', 'inactive'], true)) { $statusFilter = ''; }
if (!in_array($sort, ['newest', 'oldest', 'name', 'role'], true)) { $sort = 'newest'; }
$page = current_page();
$perPage = 10;

$where = ['1 = 1'];
$params = [];
if ($q !== '') { $where[] = '(full_name LIKE ? OR email LIKE ? OR phone LIKE ?)'; $like = '%' . $q . '%'; array_push($params, $like, $like, $like); }
if ($roleFilter !== '') { $where[] = 'role = ?'; $params[] = $roleFilter; }
if ($statusFilter !== '') { $where[] = 'status = ?'; $params[] = $statusFilter; }
$whereSql = implode(' AND ', $where);
$orderSql = match ($sort) {
    'oldest' => 'created_at ASC, id ASC',
    'name' => 'full_name ASC',
    'role' => "FIELD(role, 'admin','landlord','technician','tenant'), full_name ASC",
    default => 'created_at DESC, id DESC',
};
$count = db()->prepare("SELECT COUNT(*) FROM users WHERE $whereSql");
$count->execute($params);
$total = (int) $count->fetchColumn();
$totalPages = max(1, (int) ceil($total / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;
$stmt = db()->prepare("SELECT * FROM users WHERE $whereSql ORDER BY $orderSql LIMIT $perPage OFFSET $offset");
$stmt->execute($params);
$users = $stmt->fetchAll();

$stats = db()->query("SELECT COUNT(*) AS total, COALESCE(SUM(status = 'active'),0) AS active, COALESCE(SUM(status = 'inactive'),0) AS inactive, COALESCE(SUM(role = 'admin'),0) AS admins FROM users")->fetch();
$showAddForm = get_str('add') === '1';
$highlight = (int) get_str('highlight', '0');

$pageTitle = 'User Management · FixFlow';
$activePage = 'users';
$topbarTitle = 'Users';
include __DIR__ . '/../includes/app_header.php';
?>
<div class="page-head">
  <div><h1>User Management</h1><p>Review every FixFlow account, create new users and activate or deactivate access. Deactivated users cannot sign in.</p></div>
  <div class="page-actions">
    <button type="button" class="btn btn-brand" data-bs-toggle="collapse" data-bs-target="#addUserForm" aria-expanded="<?= $showAddForm ? 'true' : 'false' ?>" aria-controls="addUserForm"><i class="bi bi-person-plus"></i> Add user</button>
    <a href="<?= e(url('admin/activity.php')) ?>" class="btn btn-soft"><i class="bi bi-activity"></i> Activity log</a>
  </div>
</div>

<div class="stat-grid">
  <div class="stat-card"><div class="stat-card-top"><span class="stat-label">Total users</span><span class="stat-icon navy"><i class="bi bi-people"></i></span></div><div class="stat-value"><?= (int) $stats['total'] ?></div><div class="stat-meta">All registered accounts</div></div>
  <div class="stat-card"><div class="stat-card-top"><span class="stat-label">Active accounts</span><span class="stat-icon"><i class="bi bi-person-check"></i></span></div><div class="stat-value"><?= (int) $stats['active'] ?></div><div class="stat-meta up"><i class="bi bi-check2-circle"></i> Can sign in now</div></div>
  <div class="stat-card"><div class="stat-card-top"><span class="stat-label">Inactive accounts</span><span class="stat-icon terra"><i class="bi bi-person-slash"></i></span></div><div class="stat-value"><?= (int) $stats['inactive'] ?></div><div class="stat-meta <?= (int) $stats['inactive'] > 0 ? 'warn' : '' ?>">Access is blocked</div></div>
  <div class="stat-card"><div class="stat-card-top"><span class="stat-label">Administrators</span><span class="stat-icon gold"><i class="bi bi-shield-check"></i></span></div><div class="stat-value"><?= (int) $stats['admins'] ?></div><div class="stat-meta">Platform control accounts</div></div>
</div>

<div class="collapse mb-4<?= $showAddForm ? ' show' : '' ?>" id="addUserForm">
  <div class="ff-form-card">
    <div class="d-flex justify-content-between align-items-start gap-3 mb-3"><div><h2>Add a new user</h2><p class="text-muted-ff mb-0" style="font-size:.82rem">Create an account and share the temporary password securely. The user can change it from their profile.</p></div><button type="button" class="btn btn-soft btn-sm" data-bs-toggle="collapse" data-bs-target="#addUserForm" aria-label="Close form"><i class="bi bi-x-lg"></i></button></div>
    <form method="post" action="<?= e(url('admin/users.php')) ?>" autocomplete="off">
      <?= csrf_field() ?><input type="hidden" name="action" value="create_user">
      <div class="form-grid-3">
        <div><label class="form-label" for="new_full_name">Full name</label><input type="text" class="form-control" id="new_full_name" name="full_name" required minlength="2" maxlength="120" placeholder="e.g. Jordan Blake"></div>
        <div><label class="form-label" for="new_email">Email address</label><input type="email" class="form-control" id="new_email" name="email" required maxlength="190" placeholder="name@example.com"></div>
        <div><label class="form-label" for="new_phone">Phone <span class="text-muted-ff fw-normal">(optional)</span></label><input type="text" class="form-control" id="new_phone" name="phone" maxlength="30" placeholder="(555) 000-0000"></div>
        <div><label class="form-label" for="new_role">Role</label><select class="form-select" id="new_role" name="role" required><option value="tenant">Tenant</option><option value="landlord">Landlord</option><option value="technician">Technician</option><option value="admin">Administrator</option></select></div>
        <div><label class="form-label" for="new_password">Temporary password</label><input type="text" class="form-control" id="new_password" name="password" required minlength="8" maxlength="100" placeholder="At least 8 characters" autocomplete="new-password"></div>
      </div>
      <div class="form-actions"><button type="submit" class="btn btn-brand"><i class="bi bi-person-plus"></i> Create account</button><button type="button" class="btn btn-soft" data-bs-toggle="collapse" data-bs-target="#addUserForm">Cancel</button></div>
    </form>
  </div>
</div>

<div class="ff-card">
  <form method="get" action="<?= e(url('admin/users.php')) ?>" class="filter-bar">
    <div class="filter-field filter-search"><label for="q">Search</label><input type="search" class="form-control" id="q" name="q" value="<?= e($q) ?>" placeholder="Name, email or phone"></div>
    <div class="filter-field"><label for="role">Role</label><select class="form-select" id="role" name="role"><option value="">All roles</option><?php foreach ($rolesList as $r): ?><option value="<?= e($r) ?>" <?= $roleFilter === $r ? 'selected' : '' ?>><?= e(role_label($r)) ?></option><?php endforeach; ?></select></div>
    <div class="filter-field"><label for="status">Status</label><select class="form-select" id="status" name="status"><option value="">All statuses</option><option value="active" <?= $statusFilter === 'active' ? 'selected' : '' ?>>Active</option><option value="inactive" <?= $statusFilter === 'inactive' ? 'selected' : '' ?>>Inactive</option></select></div>
    <div class="filter-field"><label for="sort">Sort</label><select class="form-select" id="sort" name="sort"><option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest first</option><option value="oldest" <?= $sort === 'oldest' ? 'selected' : '' ?>>Oldest first</option><option value="name" <?= $sort === 'name' ? 'selected' : '' ?>>Name A–Z</option><option value="role" <?= $sort === 'role' ? 'selected' : '' ?>>Role</option></select></div>
    <div class="filter-actions"><button type="submit" class="btn btn-brand btn-sm"><i class="bi bi-funnel"></i> Apply</button><a href="<?= e(url('admin/users.php')) ?>" class="btn btn-soft btn-sm">Reset</a></div>
  </form>
  <?php if (!$users): ?>
    <div class="empty-state"><div class="empty-icon"><i class="bi bi-person-x"></i></div><h3>No users match your filters</h3><p>Try a different search or reset the filters to see every account.</p><a href="<?= e(url('admin/users.php')) ?>" class="btn btn-soft btn-sm">Reset filters</a></div>
  <?php else: ?>
    <div class="result-count">Showing <?= (int) $offset + 1 ?>–<?= (int) $offset + count($users) ?> of <?= $total ?> user<?= $total === 1 ? '' : 's' ?></div>
    <div class="table-wrap">
      <table class="ff-table">
        <thead><tr><th>User</th><th>Role</th><th>Phone</th><th>Status</th><th>Joined</th><th>Last sign-in</th><th class="text-end">Action</th></tr></thead>
        <tbody>
          <?php foreach ($users as $u): $isSelf = (int) $u['id'] === $userId; ?>
            <tr<?= $highlight === (int) $u['id'] ? ' style="background:#f3f8f5"' : '' ?>>
              <td><span class="table-person"><span class="user-avatar"><?= e(initials($u['full_name'])) ?></span><span><span class="cell-title"><?= e($u['full_name']) ?><?= $isSelf ? ' <span class="role-pill ms-1">You</span>' : '' ?></span><span class="cell-sub"><?= e($u['email']) ?> · #<?= (int) $u['id'] ?></span></span></span></td>
              <td><span class="role-pill <?= e($u['role']) ?>"><?= e(role_label($u['role'])) ?></span></td>
              <td><?= $u['phone'] ? e($u['phone']) : '<span class="text-muted-ff">—</span>' ?></td>
              <td><span class="active-pill<?= $u['status'] === 'active' ? '' : ' inactive' ?>"><?= e(ucfirst($u['status'])) ?></span></td>
              <td class="cell-nowrap"><?= e(format_date($u['created_at'], 'M j, Y')) ?></td>
              <td class="cell-nowrap"><?= $u['last_login_at'] ? e(time_ago($u['last_login_at'])) : '<span class="text-muted-ff">Never</span>' ?></td>
              <td class="text-end">
                <?php if ($isSelf): ?><span class="text-muted-ff" style="font-size:.76rem">Current account</span>
                <?php else: ?>
                  <form method="post" action="<?= e(url('admin/users.php?' . query_with(['highlight' => null]))) ?>" class="d-inline">
                    <?= csrf_field() ?><input type="hidden" name="action" value="toggle_status"><input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
                    <button type="submit" class="btn btn-sm <?= $u['status'] === 'active' ? 'btn-danger-soft' : 'btn-brand' ?>" data-confirm="<?= $u['status'] === 'active' ? 'Deactivate ' . e($u['full_name']) . '? They will be signed out and cannot sign in again until reactivated.' : 'Reactivate ' . e($u['full_name']) . '? They will be able to sign in again.' ?>" data-confirm-title="<?= $u['status'] === 'active' ? 'Deactivate account' : 'Reactivate account' ?>" data-confirm-label="<?= $u['status'] === 'active' ? 'Deactivate' : 'Reactivate' ?>" data-confirm-style="<?= $u['status'] === 'active' ? 'danger' : 'brand' ?>"><i class="bi <?= $u['status'] === 'active' ? 'bi-person-slash' : 'bi-person-check' ?>"></i> <?= $u['status'] === 'active' ? 'Deactivate' : 'Activate' ?></button>
                  </form>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php if ($totalPages > 1): ?>
      <div class="ff-pagination">
        <small>Page <?= $page ?> of <?= $totalPages ?></small>
        <nav aria-label="User pages"><ul class="pagination">
          <li class="page-item<?= $page <= 1 ? ' disabled' : '' ?>"><a class="page-link" href="?<?= e(query_with(['page' => max(1, $page - 1)])) ?>" aria-label="Previous"><i class="bi bi-chevron-left"></i></a></li>
          <?php foreach (page_range($page, $totalPages) as $p): ?><li class="page-item<?= $p === $page ? ' active' : '' ?>"><a class="page-link" href="?<?= e(query_with(['page' => $p])) ?>"><?= $p ?></a></li><?php endforeach; ?>
          <li class="page-item<?= $page >= $totalPages ? ' disabled' : '' ?>"><a class="page-link" href="?<?= e(query_with(['page' => min($totalPages, $page + 1)])) ?>" aria-label="Next"><i class="bi bi-chevron-right"></i></a></li>
        </ul></nav>
      </div>
    <?php endif; ?>
  <?php endif; ?>
</div>
<?php include __DIR__ . '/../includes/app_footer.php'; ?>
