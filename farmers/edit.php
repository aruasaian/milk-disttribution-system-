<?php
$pageTitle = 'Edit Farmer';
$activePage = 'farmers';
require_once __DIR__ . '/../includes/auth.php';
require_role(['admin']);
require_once __DIR__ . '/../config/database.php';
$base = app_base_url();

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) { set_flash('danger', 'Invalid farmer.'); redirect($base . '/farmers/index.php'); }

$stmt = $pdo->prepare('SELECT * FROM farmers WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$farmer = $stmt->fetch();
if (!$farmer) { set_flash('danger', 'Farmer not found.'); redirect($base . '/farmers/index.php'); }

$errors = [];
$values = [
    'farmer_code' => $farmer['farmer_code'],
    'full_name' => $farmer['full_name'],
    'national_id' => $farmer['national_id'] ?? '',
    'phone' => $farmer['phone'] ?? '',
    'gender' => $farmer['gender'] ?? 'Male',
    'location' => $farmer['location'] ?? '',
    'village' => $farmer['village'] ?? '',
    'date_registered' => $farmer['date_registered'],
    'status' => $farmer['status'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    foreach ($values as $k => $v) {
        if (isset($_POST[$k])) $values[$k] = trim((string)$_POST[$k]);
    }

    if ($values['full_name'] === '') $errors[] = 'Full name is required.';
    if ($values['farmer_code'] === '') $errors[] = 'Farmer code is required.';
    if ($values['date_registered'] === '') $errors[] = 'Date registered is required.';
    if (!in_array($values['gender'], ['Male', 'Female', 'Other'], true)) $errors[] = 'Invalid gender selected.';
    if (!in_array($values['status'], ['active', 'inactive'], true)) $errors[] = 'Invalid status selected.';

    if (empty($errors)) {
        $stmt = $pdo->prepare('SELECT id FROM farmers WHERE farmer_code = ? AND id <> ? LIMIT 1');
        $stmt->execute([$values['farmer_code'], $id]);
        if ($stmt->fetch()) $errors[] = 'Farmer code already exists. Please use a unique code.';

        if ($values['national_id'] !== '') {
            $stmt = $pdo->prepare('SELECT id FROM farmers WHERE national_id = ? AND id <> ? LIMIT 1');
            $stmt->execute([$values['national_id'], $id]);
            if ($stmt->fetch()) $errors[] = 'National ID already exists for another farmer.';
        }
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare('UPDATE farmers SET farmer_code=?, full_name=?, national_id=?, phone=?, gender=?, location=?, village=?, date_registered=?, status=? WHERE id=?');
        $stmt->execute([
            $values['farmer_code'],
            $values['full_name'],
            $values['national_id'] !== '' ? $values['national_id'] : null,
            $values['phone'] !== '' ? $values['phone'] : null,
            $values['gender'],
            $values['location'] !== '' ? $values['location'] : null,
            $values['village'] !== '' ? $values['village'] : null,
            $values['date_registered'],
            $values['status'],
            $id,
        ]);
        log_activity($pdo, current_user()['id'], 'Updated farmer', 'Farmers', 'Updated farmer #' . $id . ' (' . $values['farmer_code'] . ')');
        set_flash('success', 'Farmer updated successfully.');
        redirect($base . '/farmers/view.php?id=' . $id);
    }
}

include __DIR__ . '/../includes/header.php';
?>
<div class="content-wrapper">
    <div class="page-header">
        <div>
            <h1 class="page-title">Edit Farmer</h1>
            <p class="page-subtitle">Update farmer information for <?php echo e($farmer['farmer_code']); ?>.</p>
        </div>
        <div class="page-actions">
            <a href="<?php echo e($base); ?>/farmers/view.php?id=<?php echo $id; ?>" class="btn btn-outline-secondary"><i class="fa-solid fa-arrow-left me-2"></i>Back to Profile</a>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><i class="fa-solid fa-pen me-2 text-success"></i>Edit Farmer Details</div>
        <div class="card-body">
            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger">
                    <strong>Please fix the following:</strong>
                    <ul class="mb-0 mt-2">
                        <?php foreach ($errors as $err): ?><li><?php echo e($err); ?></li><?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="post" action="">
                <?php echo csrf_field(); ?>
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label">Farmer Code <span class="text-danger">*</span></label>
                        <input type="text" name="farmer_code" class="form-control" value="<?php echo e($values['farmer_code']); ?>" required>
                    </div>
                    <div class="col-md-8">
                        <label class="form-label">Full Name <span class="text-danger">*</span></label>
                        <input type="text" name="full_name" class="form-control" value="<?php echo e($values['full_name']); ?>" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">National ID Number</label>
                        <input type="text" name="national_id" class="form-control" value="<?php echo e($values['national_id']); ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Phone Number</label>
                        <input type="text" name="phone" class="form-control" value="<?php echo e($values['phone']); ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Gender</label>
                        <select name="gender" class="form-select">
                            <option value="Male" <?php echo $values['gender'] === 'Male' ? 'selected' : ''; ?>>Male</option>
                            <option value="Female" <?php echo $values['gender'] === 'Female' ? 'selected' : ''; ?>>Female</option>
                            <option value="Other" <?php echo $values['gender'] === 'Other' ? 'selected' : ''; ?>>Other</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Physical Location</label>
                        <input type="text" name="location" class="form-control" value="<?php echo e($values['location']); ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Village</label>
                        <input type="text" name="village" class="form-control" value="<?php echo e($values['village']); ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Date Registered <span class="text-danger">*</span></label>
                        <input type="date" name="date_registered" class="form-control" value="<?php echo e($values['date_registered']); ?>" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-select">
                            <option value="active" <?php echo $values['status'] === 'active' ? 'selected' : ''; ?>>Active</option>
                            <option value="inactive" <?php echo $values['status'] === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                        </select>
                    </div>
                </div>
                <div class="mt-4 d-flex gap-2">
                    <button type="submit" class="btn btn-success"><i class="fa-solid fa-save me-2"></i>Update Farmer</button>
                    <a href="<?php echo e($base); ?>/farmers/view.php?id=<?php echo $id; ?>" class="btn btn-light">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
