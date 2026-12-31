<?php
require_once __DIR__ . '/../config/app.php';
$user = require_role('landlord');
$userId = (int) $user['id'];

$propsStmt = db()->prepare('SELECT id, name, city FROM properties WHERE landlord_id = ? ORDER BY name');
$propsStmt->execute([$userId]);
$properties = $propsStmt->fetchAll();
$propIds = array_map(static fn($p) => (int) $p['id'], $properties);

$reqStmt = db()->prepare("SELECT r.id, r.title, r.property_id, p.name AS property_name FROM maintenance_requests r JOIN properties p ON p.id = r.property_id WHERE p.landlord_id = ? ORDER BY r.created_at DESC LIMIT 150");
$reqStmt->execute([$userId]);
$requestOptions = $reqStmt->fetchAll();

$editId = (int) get_str('edit', '0');
$editing = null;
if ($editId > 0) {
    $eStmt = db()->prepare('SELECT * FROM maintenance_expenses WHERE id = ? AND landlord_id = ?');
    $eStmt->execute([$editId, $userId]);
    $editing = $eStmt->fetch();
    if (!$editing) { flash('error', 'Expense not found.'); redirect('landlord/expenses.php'); }
}

$form = [
    'property_id' => $editing ? (string) $editing['property_id'] : get_str('property', ''),
    'request_id' => $editing ? (string) ($editing['request_id'] ?? '') : get_str('request', ''),
    'category' => $editing['category'] ?? 'General',
    'vendor' => $editing['vendor'] ?? '',
    'description' => $editing['description'] ?? '',
    'amount' => $editing ? (string) $editing['amount'] : '',
    'expense_date' => $editing['expense_date'] ?? date('Y-m-d'),
];

if (is_post()) {
    require_csrf();
    $action = post_str('action');
    try {
        if ($action === 'delete') {
            $expenseId = (int) post_str('id', '0');
            $d = db()->prepare('DELETE FROM maintenance_expenses WHERE id = ? AND landlord_id = ?');
            $d->execute([$expenseId, $userId]);
            if ($d->rowCount() === 0) { throw new RuntimeException('Expense not found.'); }
            log_activity($userId, 'expense.deleted', 'expense', $expenseId, $user['full_name'] . ' deleted expense #' . $expenseId . '.');
            flash('success', 'Expense deleted.');
        } elseif ($action === 'save') {
            $expenseId = (int) post_str('id', '0');
            foreach (array_keys($form) as $field) { $form[$field] = post_str($field); }
            $propertyId = (int) $form['property_id'];
            if (!in_array($propertyId, $propIds, true)) { throw new RuntimeException('Choose one of your properties.'); }
            $requestId = (int) $form['request_id'];
            if ($requestId > 0) {
                $rq = db()->prepare('SELECT r.id FROM maintenance_requests r JOIN properties p ON p.id = r.property_id WHERE r.id = ? AND p.landlord_id = ?');
                $rq->execute([$requestId, $userId]);
                if (!$rq->fetch()) { throw new RuntimeException('The selected maintenance request is not linked to your portfolio.'); }
            }
            $form['category'] = $form['category'] !== '' ? $form['category'] : 'General';
            if (mb_strlen($form['category']) < 2 || mb_strlen($form['category']) > 80) { throw new RuntimeException('Enter an expense category (2–80 characters).'); }
            if (mb_strlen($form['vendor']) > 120) { throw new RuntimeException('Vendor name must be under 120 characters.'); }
            if (mb_strlen($form['description']) > 500) { throw new RuntimeException('Description must be under 500 characters.'); }
            $amount = (float) $form['amount'];
            if ($amount <= 0 || $amount > 1000000) { throw new RuntimeException('Enter an amount greater than 0 and up to 1,000,000.'); }
            $dateObj = DateTime::createFromFormat('Y-m-d', $form['expense_date']);
            if (!$dateObj || $dateObj->format('Y-m-d') !== $form['expense_date']) { throw new RuntimeException('Enter a valid expense date (YYYY-MM-DD).'); }
            if ($form['expense_date'] > date('Y-m-d', strtotime('+1 year'))) { throw new RuntimeException('Expense date cannot be more than one year in the future.'); }
            if ($expenseId > 0) {
                $own = db()->prepare('SELECT id FROM maintenance_expenses WHERE id = ? AND landlord_id = ?');
                $own->execute([$expenseId, $userId]);
                if (!$own->fetch()) { throw new RuntimeException('Expense not found.'); }
                db()->prepare('UPDATE maintenance_expenses SET property_id = ?, request_id = ?, category = ?, vendor = ?, description = ?, amount = ?, expense_date = ? WHERE id = ? AND landlord_id = ?')->execute([$propertyId, $requestId > 0 ? $requestId : null, $form['category'], $form['vendor'] !== '' ? $form['vendor'] : null, $form['description'] !== '' ? $form['description'] : null, $amount, $form['expense_date'], $expenseId, $userId]);
                log_activity($userId, 'expense.updated', 'expense', $expenseId, $user['full_name'] . ' updated expense #' . $expenseId . ' (' . money($amount) . ').');
                flash('success', 'Expense updated.');
            } else {
                db()->prepare('INSERT INTO maintenance_expenses (landlord_id, property_id, request_id, category, vendor, description, amount, expense_date) VALUES (?, ?, ?, ?, ?, ?, ?, ?)')->execute([$userId, $propertyId, $requestId > 0 ? $requestId : null, $form['category'], $form['vendor'] !== '' ? $form['vendor'] : null, $form['description'] !== '' ? $form['description'] : null, $amount, $form['expense_date']]);
                $newId = (int) db()->lastInsertId();
                log_activity($userId, 'expense.created', 'expense', $newId, $user['full_name'] . ' recorded an expense of ' . money($amount) . ' for property #' . $propertyId . '.');
                flash('success', 'Expense recorded.');
            }
            redirect('landlord/expenses.php' . ($propertyId > 0 ? '?property=' . $propertyId : ''));
        } else {
            throw new RuntimeException('Unknown expense action.');
        }
    } catch (RuntimeException $e) {
        flash('error', $e->getMessage());
        if ($action === 'save') {
            // Keep the form values and re-open the form on the same request (no redirect so errors are not lost).
            $hasFormError = true;
        } else {
            redirect('landlord/expenses.php');
        }
    }
}

// Listing filters
$q = get_str('q');
$filterProperty = (int) get_str('property', '0');
$month = get_str('month');
if (!preg_match('/^\d{4}-\d{2}$/', $month)) { $month = ''; }
$page = current_page();
$perPage = 9;
$where = ['e.landlord_id = ?'];
$params = [$userId];
if ($filterProperty > 0 && in_array($filterProperty, $propIds, true)) { $where[] = 'e.property_id = ?'; $params[] = $filterProperty; } else { $filterProperty = 0; }
if ($q !== '') { $where[] = '(e.category LIKE ? OR e.vendor LIKE ? OR e.description LIKE ?)'; $like = '%' . $q . '%'; array_push($params, $like, $like, $like); }
if ($month !== '') { $where[] = 'e.expense_date >= ? AND e.expense_date < DATE_ADD(?, INTERVAL 1 MONTH)'; $monthStart = $month . '-01'; array_push($params, $monthStart, $monthStart); }
$whereSql = implode(' AND ', $where);

$sumStmt = db()->prepare("SELECT COUNT(*) AS c, COALESCE(SUM(e.amount),0) AS total FROM maintenance_expenses e WHERE $whereSql");
$sumStmt->execute($params);
$summary = $sumStmt->fetch();
$total = (int) $summary['c'];
$totalPages = max(1, (int) ceil($total / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;
$listStmt = db()->prepare("SELECT e.*, p.name AS property_name, r.title AS request_title FROM maintenance_expenses e JOIN properties p ON p.id = e.property_id LEFT JOIN maintenance_requests r ON r.id = e.request_id WHERE $whereSql ORDER BY e.expense_date DESC, e.id DESC LIMIT $perPage OFFSET $offset");
$listStmt->execute($params);
$expenses = $listStmt->fetchAll();

$monthStmt = db()->prepare("SELECT COALESCE(SUM(amount),0) FROM maintenance_expenses WHERE landlord_id = ? AND expense_date >= DATE_FORMAT(CURDATE(), '%Y-%m-01')");
$monthStmt->execute([$userId]);
$monthSpend = (float) $monthStmt->fetchColumn();
$allStmt = db()->prepare('SELECT COALESCE(SUM(amount),0) FROM maintenance_expenses WHERE landlord_id = ?');
$allStmt->execute([$userId]);
$allSpend = (float) $allStmt->fetchColumn();
$expenseCategories = ['General', 'Plumbing', 'Electrical', 'HVAC', 'Painting', 'Cleaning', 'Structural', 'Appliances', 'Preventive', 'Materials', 'Labour', 'Other'];

$pageTitle = 'Expenses · FixFlow';
$activePage = 'expenses';
$topbarTitle = 'Expenses';
include __DIR__ . '/../includes/app_header.php';
?>
<div class="page-head">
  <div><h1>Maintenance Expenses</h1><p>Record repair costs, track spending by property and keep reports accurate.</p></div>
  <div class="page-actions"><a href="<?= e(url('landlord/report.php?type=expenses&' . http_build_query(['q' => $q, 'property' => $filterProperty ?: '', 'month' => $month]))) ?>" class="btn btn-soft"><i class="bi bi-download"></i> Export CSV</a></div>
</div>

<div class="stat-grid" style="grid-template-columns:repeat(auto-fit,minmax(220px,1fr))">
  <div class="stat-card"><div class="stat-card-top"><span class="stat-label">Current month</span><span class="stat-icon gold"><i class="bi bi-calendar3"></i></span></div><div class="stat-value"><?= e(money($monthSpend)) ?></div><div class="stat-meta">All properties this month</div></div>
  <div class="stat-card"><div class="stat-card-top"><span class="stat-label">All recorded spending</span><span class="stat-icon"><i class="bi bi-cash-stack"></i></span></div><div class="stat-value"><?= e(money($allSpend)) ?></div><div class="stat-meta"><?= count($properties) ?> propert<?= count($properties) === 1 ? 'y' : 'ies' ?> in your portfolio</div></div>
  <div class="stat-card"><div class="stat-card-top"><span class="stat-label">Filtered total</span><span class="stat-icon navy"><i class="bi bi-funnel"></i></span></div><div class="stat-value"><?= e(money($summary['total'])) ?></div><div class="stat-meta"><?= $total ?> matching expense<?= $total === 1 ? '' : 's' ?></div></div>
</div>

<?php if (empty($properties)): ?>
  <div class="ff-card"><div class="empty-state"><div class="empty-icon"><i class="bi bi-buildings"></i></div><h3>Add a property first</h3><p>Expenses are linked to a property. Create your first property, then record repair costs here.</p><a href="<?= e(url('landlord/property-edit.php')) ?>" class="btn btn-brand btn-sm">Add property</a></div></div>
<?php else: ?>
<div class="row g-4">
  <div class="col-xl-8">
    <div class="ff-card">
      <form method="get" action="<?= e(url('landlord/expenses.php')) ?>" class="filter-bar">
        <div class="filter-field filter-search"><label for="q">Search</label><input type="search" class="form-control" id="q" name="q" value="<?= e($q) ?>" placeholder="Vendor, category or description"></div>
        <div class="filter-field"><label for="property_filter">Property</label><select class="form-select" id="property_filter" name="property"><option value="">All properties</option><?php foreach ($properties as $p): ?><option value="<?= (int) $p['id'] ?>" <?= $filterProperty === (int) $p['id'] ? 'selected' : '' ?>><?= e($p['name']) ?></option><?php endforeach; ?></select></div>
        <div class="filter-field" style="max-width:190px"><label for="month">Month</label><input type="month" class="form-control" id="month" name="month" value="<?= e($month) ?>"></div>
        <div class="filter-actions"><button type="submit" class="btn btn-brand btn-sm"><i class="bi bi-funnel"></i> Filter</button><a href="<?= e(url('landlord/expenses.php')) ?>" class="btn btn-soft btn-sm">Reset</a></div>
      </form>
      <?php if (!$expenses): ?>
        <div class="empty-state"><div class="empty-icon"><i class="bi bi-receipt"></i></div><h3>No expenses found</h3><p><?= ($q !== '' || $filterProperty || $month !== '') ? 'No expenses match the current filters.' : 'Record your first repair cost using the form.' ?></p></div>
      <?php else: ?>
        <div class="result-count">Showing <?= (int) $offset + 1 ?>–<?= (int) $offset + count($expenses) ?> of <?= $total ?> expense<?= $total === 1 ? '' : 's' ?></div>
        <div class="table-wrap"><table class="ff-table">
          <thead><tr><th>Date</th><th>Property</th><th>Category / vendor</th><th>Description</th><th>Amount</th><th></th></tr></thead>
          <tbody>
            <?php foreach ($expenses as $e): ?>
              <tr>
                <td class="cell-nowrap"><?= e(format_date($e['expense_date'], 'M j, Y')) ?></td>
                <td><span class="cell-title"><?= e($e['property_name']) ?></span><?php if ($e['request_title']): ?><span class="cell-sub"><a href="<?= e(url('request.php?id=' . (int) $e['request_id'])) ?>">Request #<?= (int) $e['request_id'] ?> · <?= e($e['request_title']) ?></a></span><?php endif; ?></td>
                <td><span class="cell-title"><?= e($e['category']) ?></span><span class="cell-sub"><?= $e['vendor'] ? e($e['vendor']) : 'Vendor not recorded' ?></span></td>
                <td><?= $e['description'] ? e($e['description']) : '<span class="text-muted-ff">—</span>' ?></td>
                <td class="cell-strong"><?= e(money($e['amount'])) ?></td>
                <td class="text-end"><div class="d-flex gap-1 justify-content-end"><a href="<?= e(url('landlord/expenses.php?edit=' . (int) $e['id'])) ?>" class="btn btn-soft btn-sm" aria-label="Edit expense"><i class="bi bi-pencil"></i></a>
                  <form method="post" action="<?= e(url('landlord/expenses.php')) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $e['id'] ?>"><button type="submit" class="btn btn-danger-soft btn-sm" data-confirm="Delete this expense of <?= e(money($e['amount'])) ?>? This cannot be undone." data-confirm-title="Delete expense" data-confirm-label="Delete expense" aria-label="Delete expense"><i class="bi bi-trash3"></i></button></form></div></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table></div>
        <?php if ($totalPages > 1): ?><div class="ff-pagination"><small>Page <?= $page ?> of <?= $totalPages ?></small><nav aria-label="Expense pages"><ul class="pagination"><li class="page-item<?= $page <= 1 ? ' disabled' : '' ?>"><a class="page-link" href="?<?= e(query_with(['page' => max(1, $page - 1)])) ?>" aria-label="Previous"><i class="bi bi-chevron-left"></i></a></li><?php foreach (page_range($page, $totalPages) as $pg): ?><li class="page-item<?= $pg === $page ? ' active' : '' ?>"><a class="page-link" href="?<?= e(query_with(['page' => $pg])) ?>"><?= $pg ?></a></li><?php endforeach; ?><li class="page-item<?= $page >= $totalPages ? ' disabled' : '' ?>"><a class="page-link" href="?<?= e(query_with(['page' => min($totalPages, $page + 1)])) ?>" aria-label="Next"><i class="bi bi-chevron-right"></i></a></li></ul></nav></div><?php endif; ?>
      <?php endif; ?>
    </div>
  </div>

  <div class="col-xl-4">
    <div class="ff-form-card" id="expense-form">
      <div class="d-flex align-items-start justify-content-between gap-2 mb-1"><div><h2><?= $editing ? 'Edit expense' : 'Record an expense' ?></h2><p class="text-muted-ff mb-0" style="font-size:.84rem"><?= $editing ? 'Update the details for expense #' . (int) $editing['id'] . '.' : 'Add a repair cost and link it to a property or request.' ?></p></div><?php if ($editing): ?><a href="<?= e(url('landlord/expenses.php')) ?>" class="btn btn-soft btn-sm">Cancel</a><?php endif; ?></div>
      <form method="post" action="<?= e(url('landlord/expenses.php')) ?>" class="needs-validation mt-4" novalidate>
        <?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= $editing ? (int) $editing['id'] : '' ?>">
        <div class="mb-3"><label class="form-label" for="form_property">Property <span class="required-star">*</span></label><select class="form-select" id="form_property" name="property_id" required><option value="">Choose a property</option><?php foreach ($properties as $p): ?><option value="<?= (int) $p['id'] ?>" <?= (string) $form['property_id'] === (string) $p['id'] ? 'selected' : '' ?>><?= e($p['name']) ?> · <?= e($p['city']) ?></option><?php endforeach; ?></select></div>
        <div class="mb-3"><label class="form-label" for="form_request">Linked maintenance request <span class="text-muted fw-normal">(optional)</span></label><select class="form-select" id="form_request" name="request_id"><option value="">Not linked to a request</option><?php foreach ($requestOptions as $r): ?><option value="<?= (int) $r['id'] ?>" <?= (string) $form['request_id'] === (string) $r['id'] ? 'selected' : '' ?>>#<?= (int) $r['id'] ?> · <?= e($r['title']) ?> (<?= e($r['property_name']) ?>)</option><?php endforeach; ?></select></div>
        <div class="row g-3">
          <div class="col-6"><label class="form-label" for="form_category">Category <span class="required-star">*</span></label><select class="form-select" id="form_category" name="category" required><?php foreach ($expenseCategories as $c): ?><option value="<?= e($c) ?>" <?= $form['category'] === $c ? 'selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?></select></div>
          <div class="col-6"><label class="form-label" for="form_amount">Amount (<?= e(setting('currency_symbol', '$')) ?>) <span class="required-star">*</span></label><input type="number" class="form-control" id="form_amount" name="amount" value="<?= e($form['amount']) ?>" required min="0.01" max="1000000" step="0.01" placeholder="0.00"></div>
          <div class="col-12"><label class="form-label" for="form_vendor">Vendor <span class="text-muted fw-normal">(optional)</span></label><input type="text" class="form-control" id="form_vendor" name="vendor" value="<?= e($form['vendor']) ?>" maxlength="120" placeholder="e.g. Rivera Home Services"></div>
          <div class="col-12"><label class="form-label" for="form_date">Expense date <span class="required-star">*</span></label><input type="date" class="form-control" id="form_date" name="expense_date" value="<?= e($form['expense_date']) ?>" required></div>
          <div class="col-12"><label class="form-label" for="form_description">Description <span class="text-muted fw-normal">(optional)</span></label><textarea class="form-control" id="form_description" name="description" rows="3" maxlength="500" placeholder="What was repaired or supplied?"><?= e($form['description']) ?></textarea></div>
        </div>
        <div class="form-actions"><button type="submit" class="btn btn-brand w-100"><i class="bi bi-check2"></i> <?= $editing ? 'Save expense' : 'Record expense' ?></button></div>
      </form>
      <div class="notice-demo mt-3"><i class="bi bi-info-circle"></i> Expenses drive the monthly spending cards, charts and CSV reports. Demo records are included.</div>
    </div>
  </div>
</div>
<?php endif; ?>
<?php include __DIR__ . '/../includes/app_footer.php'; ?>
