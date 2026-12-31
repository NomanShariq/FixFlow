<?php
/** CSV report exports for landlords (requests or expenses). */
require_once __DIR__ . '/../config/app.php';
$user = require_role('landlord');
$userId = (int) $user['id'];
$type = get_str('type', 'requests');

if ($type === 'expenses') {
    $where = ['e.landlord_id = ?'];
    $params = [$userId];
    $q = get_str('q');
    $propertyId = (int) get_str('property', '0');
    $month = get_str('month');
    if ($q !== '') { $where[] = '(e.category LIKE ? OR e.vendor LIKE ? OR e.description LIKE ?)'; $like = '%' . $q . '%'; array_push($params, $like, $like, $like); }
    if ($propertyId > 0) { $where[] = 'e.property_id = ?'; $params[] = $propertyId; }
    if (preg_match('/^\d{4}-\d{2}$/', $month)) { $where[] = 'e.expense_date >= ? AND e.expense_date < DATE_ADD(?, INTERVAL 1 MONTH)'; $params[] = $month . '-01'; $params[] = $month . '-01'; }
    $stmt = db()->prepare('SELECT e.expense_date, p.name AS property_name, e.request_id, e.category, e.vendor, e.description, e.amount FROM maintenance_expenses e JOIN properties p ON p.id = e.property_id WHERE ' . implode(' AND ', $where) . ' ORDER BY e.expense_date DESC, e.id DESC');
    $stmt->execute($params);
    $filename = 'fixflow-expenses-' . date('Y-m-d') . '.csv';
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Pragma: no-cache');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Expense Date', 'Property', 'Request ID', 'Category', 'Vendor', 'Description', 'Amount (' . setting('currency_symbol', '$') . ')']);
    foreach ($stmt->fetchAll() as $row) {
        fputcsv($out, [$row['expense_date'], $row['property_name'], $row['request_id'] ? '#' . $row['request_id'] : '', $row['category'], $row['vendor'], $row['description'], number_format((float) $row['amount'], 2, '.', '')]);
    }
    fclose($out);
    log_activity($userId, 'report.exported', 'report', null, $user['full_name'] . ' exported an expense report.');
    exit;
}

$where = ['p.landlord_id = ?'];
$params = [$userId];
$q = get_str('q');
$status = get_str('status');
$priority = get_str('priority');
$category = (int) get_str('category', '0');
$propertyId = (int) get_str('property', '0');
if ($q !== '') { $where[] = '(r.title LIKE ? OR r.description LIKE ? OR tu.full_name LIKE ? OR CAST(r.id AS CHAR) = ?)'; $like = '%' . $q . '%'; array_push($params, $like, $like, $like, $q); }
if (in_array($status, ['submitted', 'under_review', 'approved', 'assigned', 'in_progress', 'completed', 'rejected'], true)) { $where[] = 'r.status = ?'; $params[] = $status; }
if (in_array($priority, ['low', 'medium', 'high', 'urgent'], true)) { $where[] = 'r.priority = ?'; $params[] = $priority; }
if ($category > 0) { $where[] = 'r.category_id = ?'; $params[] = $category; }
if ($propertyId > 0) { $where[] = 'r.property_id = ?'; $params[] = $propertyId; }
$stmt = db()->prepare("SELECT r.id, r.title, p.name AS property_name, pu.unit_number, tu.full_name AS tenant_name, c.name AS category_name, r.priority, r.status, tech.full_name AS technician_name, r.created_at, r.approved_at, r.completed_at, r.rejection_reason FROM maintenance_requests r JOIN properties p ON p.id = r.property_id JOIN users tu ON tu.id = r.tenant_id LEFT JOIN property_units pu ON pu.id = r.unit_id LEFT JOIN maintenance_categories c ON c.id = r.category_id LEFT JOIN technician_assignments ta ON ta.request_id = r.id LEFT JOIN users tech ON tech.id = ta.technician_id WHERE " . implode(' AND ', $where) . ' ORDER BY r.created_at DESC');
$stmt->execute($params);
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="fixflow-maintenance-requests-' . date('Y-m-d') . '.csv"');
header('Pragma: no-cache');
$out = fopen('php://output', 'w');
fputcsv($out, ['Request ID', 'Title', 'Property', 'Unit', 'Tenant', 'Category', 'Priority', 'Status', 'Technician', 'Submitted', 'Approved', 'Completed', 'Rejection reason']);
foreach ($stmt->fetchAll() as $row) {
    fputcsv($out, ['#' . $row['id'], $row['title'], $row['property_name'], $row['unit_number'], $row['tenant_name'], $row['category_name'], ucfirst($row['priority']), status_meta($row['status'])['label'], $row['technician_name'], $row['created_at'], $row['approved_at'], $row['completed_at'], $row['rejection_reason']]);
}
fclose($out);
log_activity($userId, 'report.exported', 'report', null, $user['full_name'] . ' exported a maintenance request report.');
exit;
