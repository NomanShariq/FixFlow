<?php
require_once __DIR__ . '/../config/app.php';
$user = require_role('admin');
$userId = (int) $user['id'];

$slugify = static function (string $name): string {
    $slug = strtolower(trim((string) preg_replace('/[^a-z0-9]+/i', '-', $name), '-'));
    return $slug !== '' ? $slug : 'category';
};
$validIcon = static fn(string $icon): bool => (bool) preg_match('/^bi-[a-z0-9-]{2,50}$/', $icon);

if (is_post()) {
    require_csrf();
    $action = post_str('action');
    try {
        if ($action === 'add') {
            $name = post_str('name');
            $icon = post_str('icon', 'bi-tools');
            $sort = (int) post_str('sort_order', '0');
            if (mb_strlen($name) < 2 || mb_strlen($name) > 80) { throw new RuntimeException('Category name must be between 2 and 80 characters.'); }
            if (!$validIcon($icon)) { throw new RuntimeException('Choose a valid Bootstrap icon name, for example bi-tools.'); }
            if ($sort < 0 || $sort > 999) { throw new RuntimeException('Sort order must be between 0 and 999.'); }
            $dup = db()->prepare('SELECT id FROM maintenance_categories WHERE name = ?');
            $dup->execute([$name]);
            if ($dup->fetch()) { throw new RuntimeException('A category with that name already exists.'); }
            $base = $slugify($name); $slug = $base; $n = 2;
            $chk = db()->prepare('SELECT id FROM maintenance_categories WHERE slug = ?');
            while (true) { $chk->execute([$slug]); if (!$chk->fetch()) { break; } $slug = $base . '-' . $n++; }
            db()->prepare('INSERT INTO maintenance_categories (name, slug, icon, sort_order, is_active) VALUES (?, ?, ?, ?, 1)')->execute([$name, $slug, $icon, $sort]);
            $newId = (int) db()->lastInsertId();
            log_activity($userId, 'category.created', 'category', $newId, $user['full_name'] . ' added the maintenance category "' . $name . '".');
            flash('success', 'Category "' . $name . '" added.');
        } elseif ($action === 'update') {
            $id = (int) post_str('id', '0');
            $name = post_str('name');
            $icon = post_str('icon', 'bi-tools');
            $sort = (int) post_str('sort_order', '0');
            $stmt = db()->prepare('SELECT * FROM maintenance_categories WHERE id = ?');
            $stmt->execute([$id]);
            $cat = $stmt->fetch();
            if (!$cat) { throw new RuntimeException('Category not found.'); }
            if (mb_strlen($name) < 2 || mb_strlen($name) > 80) { throw new RuntimeException('Category name must be between 2 and 80 characters.'); }
            if (!$validIcon($icon)) { throw new RuntimeException('Choose a valid Bootstrap icon name, for example bi-tools.'); }
            if ($sort < 0 || $sort > 999) { throw new RuntimeException('Sort order must be between 0 and 999.'); }
            $dup = db()->prepare('SELECT id FROM maintenance_categories WHERE name = ? AND id <> ?');
            $dup->execute([$name, $id]);
            if ($dup->fetch()) { throw new RuntimeException('Another category already uses that name.'); }
            db()->prepare('UPDATE maintenance_categories SET name = ?, icon = ?, sort_order = ? WHERE id = ?')->execute([$name, $icon, $sort, $id]);
            log_activity($userId, 'category.updated', 'category', $id, $user['full_name'] . ' updated the maintenance category "' . $cat['name'] . '" to "' . $name . '".');
            flash('success', 'Category "' . $name . '" updated.');
        } elseif ($action === 'toggle') {
            $id = (int) post_str('id', '0');
            $stmt = db()->prepare('SELECT * FROM maintenance_categories WHERE id = ?');
            $stmt->execute([$id]);
            $cat = $stmt->fetch();
            if (!$cat) { throw new RuntimeException('Category not found.'); }
            if ((int) $cat['is_active'] === 1) {
                $activeCount = (int) db()->query('SELECT COUNT(*) FROM maintenance_categories WHERE is_active = 1')->fetchColumn();
                if ($activeCount <= 1) { throw new RuntimeException('Keep at least one active category so tenants can submit requests.'); }
            }
            $new = (int) $cat['is_active'] === 1 ? 0 : 1;
            db()->prepare('UPDATE maintenance_categories SET is_active = ? WHERE id = ?')->execute([$new, $id]);
            log_activity($userId, 'category.' . ($new ? 'enabled' : 'disabled'), 'category', $id, $user['full_name'] . ($new ? ' enabled ' : ' disabled ') . ' the maintenance category "' . $cat['name'] . '".');
            flash('success', 'Category "' . $cat['name'] . '" is now ' . ($new ? 'active' : 'inactive') . '.');
        } elseif ($action === 'delete') {
            $id = (int) post_str('id', '0');
            $stmt = db()->prepare('SELECT * FROM maintenance_categories WHERE id = ?');
            $stmt->execute([$id]);
            $cat = $stmt->fetch();
            if (!$cat) { throw new RuntimeException('Category not found.'); }
            $used = db()->prepare('SELECT COUNT(*) FROM maintenance_requests WHERE category_id = ?');
            $used->execute([$id]);
            $usedCount = (int) $used->fetchColumn();
            if ($usedCount > 0) { throw new RuntimeException('This category is used by ' . $usedCount . ' request' . ($usedCount === 1 ? '' : 's') . ' and cannot be deleted. Deactivate it instead to keep history intact.'); }
            if ((int) db()->query('SELECT COUNT(*) FROM maintenance_categories')->fetchColumn() <= 1) { throw new RuntimeException('At least one maintenance category is required.'); }
            db()->prepare('DELETE FROM maintenance_categories WHERE id = ?')->execute([$id]);
            log_activity($userId, 'category.deleted', 'category', null, $user['full_name'] . ' deleted the maintenance category "' . $cat['name'] . '".');
            flash('success', 'Category "' . $cat['name'] . '" deleted.');
        } else {
            throw new RuntimeException('Unknown category action.');
        }
    } catch (RuntimeException $e) {
        flash('error', $e->getMessage());
    } catch (Throwable $e) {
        error_log('Admin category action failed: ' . $e->getMessage());
        flash('error', 'The action could not be completed. Please try again.');
    }
    redirect('admin/categories.php');
}

$categories = db()->query("SELECT c.*, (SELECT COUNT(*) FROM maintenance_requests r WHERE r.category_id = c.id) AS request_count FROM maintenance_categories c ORDER BY c.sort_order, c.name")->fetchAll();
$total = count($categories);
$active = count(array_filter($categories, static fn($c) => (int) $c['is_active'] === 1));
$mostUsed = null;
foreach ($categories as $c) { if ($mostUsed === null || (int) $c['request_count'] > (int) $mostUsed['request_count']) { $mostUsed = $c; } }

$pageTitle = 'Maintenance Categories · FixFlow';
$activePage = 'categories';
$topbarTitle = 'Categories';
include __DIR__ . '/../includes/app_header.php';
?>
<div class="page-head">
  <div><h1>Maintenance Categories</h1><p>Control the categories tenants choose when they report an issue. Inactive categories stay visible in past requests but cannot be selected for new ones.</p></div>
  <div class="page-actions">
    <button type="button" class="btn btn-brand" data-bs-toggle="collapse" data-bs-target="#addCategory" aria-expanded="false" aria-controls="addCategory"><i class="bi bi-plus-lg"></i> Add category</button>
  </div>
</div>

<div class="stat-grid">
  <div class="stat-card"><div class="stat-card-top"><span class="stat-label">Total categories</span><span class="stat-icon navy"><i class="bi bi-tags"></i></span></div><div class="stat-value"><?= $total ?></div><div class="stat-meta">Configured on the platform</div></div>
  <div class="stat-card"><div class="stat-card-top"><span class="stat-label">Active categories</span><span class="stat-icon"><i class="bi bi-toggle-on"></i></span></div><div class="stat-value"><?= $active ?></div><div class="stat-meta up">Available to tenants</div></div>
  <div class="stat-card"><div class="stat-card-top"><span class="stat-label">Inactive categories</span><span class="stat-icon terra"><i class="bi bi-toggle-off"></i></span></div><div class="stat-value"><?= $total - $active ?></div><div class="stat-meta">Hidden on new requests</div></div>
  <div class="stat-card"><div class="stat-card-top"><span class="stat-label">Most used category</span><span class="stat-icon gold"><i class="bi bi-trophy"></i></span></div><div class="stat-value" style="font-size:1.3rem"><?= e($mostUsed['name'] ?? '—') ?></div><div class="stat-meta"><?= $mostUsed ? (int) $mostUsed['request_count'] . ' request' . ((int) $mostUsed['request_count'] === 1 ? '' : 's') : 'No requests yet' ?></div></div>
</div>

<div class="collapse mb-4" id="addCategory">
  <div class="ff-form-card">
    <h2>Add a category</h2>
    <p class="text-muted-ff mb-3" style="font-size:.82rem">The category name appears to tenants, landlords and technicians. Use a Bootstrap Icons class for its icon.</p>
    <form method="post" action="<?= e(url('admin/categories.php')) ?>">
      <?= csrf_field() ?><input type="hidden" name="action" value="add">
      <div class="form-grid-3">
        <div><label class="form-label" for="add_name">Name</label><input type="text" class="form-control" id="add_name" name="name" required minlength="2" maxlength="80" placeholder="e.g. Pest Control"></div>
        <div><label class="form-label" for="add_icon">Bootstrap icon class</label><input type="text" class="form-control" id="add_icon" name="icon" required value="bi-tools" maxlength="60" list="iconList"><datalist id="iconList"><option value="bi-tools"></option><option value="bi-droplet"></option><option value="bi-lightning-charge"></option><option value="bi-thermometer-half"></option><option value="bi-brush"></option><option value="bi-stars"></option><option value="bi-bricks"></option><option value="bi-plug"></option><option value="bi-bug"></option><option value="bi-wind"></option><option value="bi-shield-check"></option><option value="bi-three-dots"></option></datalist></div>
        <div><label class="form-label" for="add_sort">Sort order</label><input type="number" class="form-control" id="add_sort" name="sort_order" required min="0" max="999" value="<?= $total + 1 ?>"></div>
      </div>
      <div class="form-actions"><button type="submit" class="btn btn-brand"><i class="bi bi-plus-lg"></i> Add category</button><button type="button" class="btn btn-soft" data-bs-toggle="collapse" data-bs-target="#addCategory">Cancel</button></div>
    </form>
  </div>
</div>

<div class="ff-card">
  <div class="ff-card-head"><div><h2>All categories</h2><p>Edit a name, icon or order inline, then save the row. Categories with existing requests cannot be deleted.</p></div></div>
  <div class="ff-card-body ff-card-body-flush">
    <?php if (!$categories): ?><div class="empty-state"><div class="empty-icon"><i class="bi bi-tags"></i></div><h3>No categories yet</h3><p>Add at least one category so tenants can submit maintenance requests.</p></div><?php else: ?>
      <div class="table-wrap">
        <table class="ff-table">
          <thead><tr><th>Category</th><th>Name</th><th>Icon class</th><th>Order</th><th>Requests</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
          <tbody>
            <?php foreach ($categories as $c): ?>
              <tr>
                <td><span class="stat-icon" style="width:38px;height:38px;border-radius:11px"><i class="bi <?= e($c['icon']) ?>"></i></span></td>
                <td style="min-width:190px">
                  <form method="post" action="<?= e(url('admin/categories.php')) ?>" id="catForm<?= (int) $c['id'] ?>" class="d-flex gap-2 align-items-center flex-wrap">
                    <?= csrf_field() ?><input type="hidden" name="action" value="update"><input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                    <label class="visually-hidden" for="cat_name_<?= (int) $c['id'] ?>">Category name</label>
                    <input type="text" class="form-control form-control-sm" id="cat_name_<?= (int) $c['id'] ?>" name="name" value="<?= e($c['name']) ?>" required minlength="2" maxlength="80" style="max-width:190px;min-width:140px">
                  </form>
                  <span class="cell-sub mt-1">Slug: <?= e($c['slug']) ?> · #<?= (int) $c['id'] ?></span>
                </td>
                <td style="min-width:170px">
                  <label class="visually-hidden" for="cat_icon_<?= (int) $c['id'] ?>">Icon class</label>
                  <input type="text" class="form-control form-control-sm" id="cat_icon_<?= (int) $c['id'] ?>" name="icon" value="<?= e($c['icon']) ?>" form="catForm<?= (int) $c['id'] ?>" required maxlength="60" list="iconList" style="max-width:170px">
                </td>
                <td style="min-width:90px">
                  <label class="visually-hidden" for="cat_sort_<?= (int) $c['id'] ?>">Sort order</label>
                  <input type="number" class="form-control form-control-sm" id="cat_sort_<?= (int) $c['id'] ?>" name="sort_order" value="<?= (int) $c['sort_order'] ?>" form="catForm<?= (int) $c['id'] ?>" required min="0" max="999" style="max-width:90px">
                </td>
                <td><span class="cell-title" style="font-weight:700"><?= (int) $c['request_count'] ?></span><span class="cell-sub">linked</span></td>
                <td><span class="active-pill<?= (int) $c['is_active'] === 1 ? '' : ' inactive' ?>"><?= (int) $c['is_active'] === 1 ? 'Active' : 'Inactive' ?></span></td>
                <td class="text-end" style="min-width:280px">
                  <div class="d-inline-flex gap-1 flex-wrap justify-content-end">
                    <button type="submit" form="catForm<?= (int) $c['id'] ?>" class="btn btn-soft btn-sm"><i class="bi bi-check2"></i> Save</button>
                    <form method="post" action="<?= e(url('admin/categories.php')) ?>" class="d-inline">
                      <?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                      <button type="submit" class="btn btn-soft btn-sm"><i class="bi <?= (int) $c['is_active'] === 1 ? 'bi-pause-circle' : 'bi-play-circle' ?>"></i> <?= (int) $c['is_active'] === 1 ? 'Deactivate' : 'Activate' ?></button>
                    </form>
                    <form method="post" action="<?= e(url('admin/categories.php')) ?>" class="d-inline">
                      <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                      <button type="submit" class="btn btn-danger-soft btn-sm" data-confirm="Delete the category &quot;<?= e($c['name']) ?>&quot;? This only works when no requests use it." data-confirm-title="Delete category" data-confirm-label="Delete"><i class="bi bi-trash3"></i></button>
                    </form>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</div>
<?php include __DIR__ . '/../includes/app_footer.php'; ?>
