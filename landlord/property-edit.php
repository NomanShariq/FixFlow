<?php
require_once __DIR__ . '/../config/app.php';
$user = require_role('landlord');
$userId = (int) $user['id'];
$id = (int) get_str('id', '0');
$isEdit = $id > 0;
$property = null;

if ($isEdit) {
    $stmt = db()->prepare('SELECT * FROM properties WHERE id = ? AND landlord_id = ?');
    $stmt->execute([$id, $userId]);
    $property = $stmt->fetch();
    if (!$property) { abort_page(404, 'Property not found', 'This property does not exist or does not belong to your account.'); }
}

$types = ['Apartment Building', 'Townhouse', 'Single Family Home', 'Commercial', 'Condo'];
$statuses = ['active' => 'Active', 'inactive' => 'Inactive', 'under_maintenance' => 'Under Maintenance'];
$errors = [];
$form = [
    'name' => $property['name'] ?? '',
    'address' => $property['address'] ?? '',
    'city' => $property['city'] ?? '',
    'property_type' => $property['property_type'] ?? 'Apartment Building',
    'total_units' => (string) ($property['total_units'] ?? '1'),
    'description' => $property['description'] ?? '',
    'status' => $property['status'] ?? 'active',
];

if (is_post()) {
    require_csrf();
    foreach (array_keys($form) as $field) { $form[$field] = post_str($field); }
    if (mb_strlen($form['name']) < 3 || mb_strlen($form['name']) > 160) { $errors['name'] = 'Enter a property name (3–160 characters).'; }
    if (mb_strlen($form['address']) < 5 || mb_strlen($form['address']) > 255) { $errors['address'] = 'Enter a street address (5–255 characters).'; }
    if (mb_strlen($form['city']) < 2 || mb_strlen($form['city']) > 100) { $errors['city'] = 'Enter a city or city and state (2–100 characters).'; }
    if (!in_array($form['property_type'], $types, true)) { $errors['property_type'] = 'Choose a valid property type.'; }
    $totalUnits = (int) $form['total_units'];
    if ($totalUnits < 1 || $totalUnits > 500) { $errors['total_units'] = 'Total units must be between 1 and 500.'; }
    if (mb_strlen($form['description']) > 2000) { $errors['description'] = 'Keep the description under 2,000 characters.'; }
    if (!isset($statuses[$form['status']])) { $errors['status'] = 'Choose a valid property status.'; }
    if ($isEdit && !$errors) {
        $unitStmt = db()->prepare('SELECT COUNT(*) FROM property_units WHERE property_id = ?');
        $unitStmt->execute([$id]);
        $existingUnits = (int) $unitStmt->fetchColumn();
        if ($totalUnits < $existingUnits) { $errors['total_units'] = 'This property already has ' . $existingUnits . ' units. Total units cannot be lower than that.'; }
    }

    $upload = null;
    if (!$errors) {
        try { $upload = handle_image_upload('image', 'properties'); } catch (RuntimeException $e) { $errors['image'] = $e->getMessage(); }
    }

    if (!$errors) {
        if ($isEdit) {
            $oldImage = $property['image'];
            $image = $upload ? $upload['path'] : $oldImage;
            $upd = db()->prepare('UPDATE properties SET name = ?, address = ?, city = ?, property_type = ?, total_units = ?, description = ?, image = ?, status = ? WHERE id = ? AND landlord_id = ?');
            $upd->execute([$form['name'], $form['address'], $form['city'], $form['property_type'], $totalUnits, $form['description'] !== '' ? $form['description'] : null, $image, $form['status'], $id, $userId]);
            if ($upload && $oldImage && str_starts_with($oldImage, 'uploads/properties/') && is_file(ROOT_PATH . '/' . $oldImage)) { @unlink(ROOT_PATH . '/' . $oldImage); }
            log_activity($userId, 'property.updated', 'property', $id, $user['full_name'] . ' updated property ' . $form['name'] . '.');
            flash('success', 'Property updated successfully.');
            redirect('landlord/property-view.php?id=' . $id);
        }
        $image = $upload ? $upload['path'] : null;
        $ins = db()->prepare('INSERT INTO properties (landlord_id, name, address, city, property_type, total_units, description, image, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $ins->execute([$userId, $form['name'], $form['address'], $form['city'], $form['property_type'], $totalUnits, $form['description'] !== '' ? $form['description'] : null, $image, $form['status']]);
        $newId = (int) db()->lastInsertId();
        log_activity($userId, 'property.created', 'property', $newId, $user['full_name'] . ' added property ' . $form['name'] . '.');
        flash('success', 'Property created. Add its units and assign tenants next.');
        redirect('landlord/property-view.php?id=' . $newId);
    }
}

$pageTitle = ($isEdit ? 'Edit Property' : 'Add Property') . ' · FixFlow';
$activePage = 'properties';
$topbarTitle = $isEdit ? 'Edit Property' : 'Add Property';
$topbarCrumb = 'Landlord workspace · Properties';
include __DIR__ . '/../includes/app_header.php';
?>
<div class="page-head">
  <div><h1><?= $isEdit ? 'Edit property' : 'Add a new property' ?></h1><p><?= $isEdit ? 'Update the details and presentation for this property.' : 'Create the property record first. You can add units and tenants right after saving.' ?></p></div>
  <div class="page-actions"><a href="<?= e(url($isEdit ? 'landlord/property-view.php?id=' . $id : 'landlord/properties.php')) ?>" class="btn btn-soft"><i class="bi bi-arrow-left"></i> Cancel</a></div>
</div>

<?php if ($errors): ?><div class="ff-alert error"><i class="bi bi-exclamation-octagon-fill"></i><div><strong>Please check the form.</strong><ul class="mb-0 mt-1 ps-3"><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div></div><?php endif; ?>

<form method="post" action="<?= e(url('landlord/property-edit.php' . ($isEdit ? '?id=' . $id : ''))) ?>" enctype="multipart/form-data" class="needs-validation" novalidate>
  <?= csrf_field() ?>
  <div class="row g-4">
    <div class="col-lg-8">
      <div class="ff-form-card">
        <h2>Property details</h2>
        <p class="text-muted-ff mb-4" style="font-size:.86rem">Fields marked with <span class="required-star">*</span> are required.</p>
        <div class="row g-3">
          <div class="col-md-7">
            <label class="form-label" for="name">Property name <span class="required-star">*</span></label>
            <input type="text" class="form-control" id="name" name="name" value="<?= e($form['name']) ?>" required minlength="3" maxlength="160" placeholder="e.g. Maple Court Residences">
            <div class="invalid-feedback">Enter a property name.</div>
          </div>
          <div class="col-md-5">
            <label class="form-label" for="property_type">Property type <span class="required-star">*</span></label>
            <select class="form-select" id="property_type" name="property_type" required><?php foreach ($types as $t): ?><option value="<?= e($t) ?>" <?= $form['property_type'] === $t ? 'selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?></select>
          </div>
          <div class="col-md-7">
            <label class="form-label" for="address">Street address <span class="required-star">*</span></label>
            <input type="text" class="form-control" id="address" name="address" value="<?= e($form['address']) ?>" required minlength="5" maxlength="255" placeholder="e.g. 128 Maple Avenue" autocomplete="street-address">
            <div class="invalid-feedback">Enter the street address.</div>
          </div>
          <div class="col-md-5">
            <label class="form-label" for="city">City <span class="required-star">*</span></label>
            <input type="text" class="form-control" id="city" name="city" value="<?= e($form['city']) ?>" required minlength="2" maxlength="100" placeholder="e.g. Portland, OR" autocomplete="address-level2">
            <div class="invalid-feedback">Enter a city.</div>
          </div>
          <div class="col-md-4">
            <label class="form-label" for="total_units">Total units <span class="required-star">*</span></label>
            <input type="number" class="form-control" id="total_units" name="total_units" value="<?= e($form['total_units']) ?>" required min="1" max="500" step="1">
          </div>
          <div class="col-md-8">
            <label class="form-label" for="status">Property status <span class="required-star">*</span></label>
            <select class="form-select" id="status" name="status" required><?php foreach ($statuses as $key => $label): ?><option value="<?= e($key) ?>" <?= $form['status'] === $key ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select>
          </div>
          <div class="col-12">
            <label class="form-label" for="description">Description <span class="text-muted fw-normal">(optional)</span></label>
            <textarea class="form-control" id="description" name="description" rows="4" maxlength="2000" placeholder="Describe the property, its amenities and what makes it a good place to live."><?= e($form['description']) ?></textarea>
          </div>
          <div class="col-12">
            <label class="form-label" for="image">Property photo <span class="text-muted fw-normal">(<?= $isEdit && $property['image'] ? 'optional — upload to replace' : 'optional' ?>)</span></label>
            <label class="upload-zone" for="image">
              <i class="bi bi-image"></i><strong>Click to upload a property photo</strong><small>JPG, PNG, WebP or GIF · up to 5 MB · landscape photos look best</small>
              <input type="file" id="image" name="image" accept="image/jpeg,image/png,image/webp,image/gif" data-preview="propImagePreview">
            </label>
            <div class="upload-preview" id="propImagePreview"><img src="" alt="Selected property image preview"><div><strong></strong><small></small></div><button type="button" aria-label="Remove selected image"><i class="bi bi-x-lg"></i></button></div>
          </div>
        </div>
        <div class="form-actions">
          <button type="submit" class="btn btn-brand"><i class="bi bi-check2"></i> <?= $isEdit ? 'Save changes' : 'Create property' ?></button>
          <a href="<?= e(url($isEdit ? 'landlord/property-view.php?id=' . $id : 'landlord/properties.php')) ?>" class="btn btn-soft">Cancel</a>
        </div>
      </div>
    </div>
    <div class="col-lg-4">
      <div class="stack">
        <div class="ff-card">
          <div class="ff-card-head"><div><h2>Current photo</h2><p>Shown on your property cards and pages.</p></div></div>
          <div class="ff-card-body">
            <div class="feature-row-img" style="aspect-ratio:16/10;border-radius:14px"><img src="<?= e(property_image_url($property['image'] ?? null)) ?>" alt="Current property photo" id="currentPropImage"></div>
            <p class="form-hint mb-0 mt-2"><?= $isEdit && $property['image'] ? 'Upload a new image to replace this one.' : 'If you do not upload a photo, a default property image is used.' ?></p>
          </div>
        </div>
        <div class="notice-demo"><i class="bi bi-info-circle"></i> <strong>Demo data:</strong> properties you create are saved to the local MySQL database and persist across sessions.</div>
      </div>
    </div>
  </div>
</form>
<?php include __DIR__ . '/../includes/app_footer.php'; ?>
