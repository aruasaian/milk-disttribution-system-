<?php
$pageTitle = 'Edit User';
$activePage = 'users';
require_once __DIR__ . '/../includes/auth.php';
require_role(['admin']);
require_once __DIR__ . '/../config/database.php';
$base = app_base_url();

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) { set_flash('danger', 'Invalid user.'); redirect($base . '/users/index.php'); }

$stmt = $pdo->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$userRow = $stmt->fetch();
if (!$userRow) { set_flash('danger', 'User not found.'); redirect($base . '/users/index.php'); }

$errors = [];
$values = [
    'full_name' => $userRow['full_name'],
    'username' => $userRow['username'],
    'email' => $userRow['email'],
    'phone' => $userRow['phone'] ?? '',
    'role' => $userRow['role'],
    'status' => $userRow['status'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    foreach ($values as $k => $v) { if (isset($_POST[$k])) $values[$k] = trim((string)$_POST[$k]); }
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if ($values['full_name'] === '') $errors[] = 'Full name is required.';
    if ($values['username'] === '') $errors[] = 'Username is required.';
    elseif (!preg_match('/^[A-Za-z0-9_\.\-]{3,50}$/', $values['username'])) $errors[] = 'Username must be 3-50 characters (letters, numbers, dot, underscore, dash).';
    if ($values['email'] === '' || !filter_var($values['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'A valid email address is required.';
    if (!in_array($values['role'], ['admin','collector','accountant'], true)) $errors[] = 'Invalid role selected.';
    if (!in_array($values['status'], ['active','inactive'], true)) $errors[] = 'Invalid status selected.';
    if ($password !== '' && strlen($password) < 6) $errors[] = 'New password must be at least 6 characters.';
    if ($password !== $confirm) $errors[] = 'Passwords do not match.';

    // Prevent admin from locking themselves out
    if ((int)$userRow['id'] === (int)current_user()['id']) {
        if ($values['status'] !== 'active') $errors[] = 'You cannot deactivate your own account.';
        if ($values['role'] !== 'admin') $errors[] = 'You cannot change your own role from administrator.';
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare('SELECT id FROM users WHERE username = ? AND id <> ? LIMIT 1');
        $stmt->execute([$values['username'], $id]);
        if ($stmt->fetch()) $errors[] = 'Username already exists.';
        $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ? AND id <> ? LIMIT 1');
        $stmt->execute([$values['email'], $id]);
        if ($stmt->fetch()) $errors[] = 'Email already exists.';
    }

    if (empty($errors)) {
        if ($password !== '') {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare('UPDATE users SET username=?, email=?, password_hash=?, full_name=?, role=?, phone=?, status=? WHERE id=?');
            $stmt->execute([$values['username'], $values['email'], $hash, $values['full_name'], $values['role'], $values['phone'] !== '' ? $values['phone'] : null, $values['status'], $id]);
            log_activity($pdo, current_user()['id'], 'Updated user (password reset)', 'Users', 'Updated user #' . $id . ' (' . $values['username'] . ')');
        } else {
            $stmt = $pdo->prepare('UPDATE users SET username=?, email=?, full_name=?, role=?, phone=?, status=? WHERE id=?');
            $stmt->execute([$values['username'], $values['email'], $values['full_name'], $values['role'], $values['phone'] !== '' ? $values['phone'] : null, $values['status'], $id]);
            log_activity($pdo, current_user()['id'], 'Updated user', 'Users', 'Updated user #' . $id . ' (' . $values['username'] . ')');
        }
        set_flash('success', 'User updated successfully.');
        redirect($base . '/users/index.php');
    }
}

include __DIR__ . '/../includes/header.php';
?>
<div class="content-wrapper">
    <div class="page-header">
        <div>
            <h1 class="page-title">Edit User</h1>
            <p class="page-subtitle">Update user details, role, or reset password.</p>
        </div>
        <div class="page-actions">
            <a href="<?php echo e($base); ?>/users/index.php" class="btn btn-outline-secondary"><i class="fa-solid fa-arrow-left me-2"></i>Back</a>
        </div>
    </div>
    <div class="card">
        <div class="card-header"><i class="fa-solid fa-user-pen me-2 text-success"></i>Edit User: <?php echo e($userRow['username']); ?></div>
        <div class="card-body">
            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger"><strong>Please fix the following:</strong><ul class="mb-0 mt-2"><?php foreach ($errors as $err): ?><li><?php echo e($err); ?></li><?php endforeach; ?></ul></div>
            <?php endif; ?>
            <form method="post">
                <?php echo csrf_field(); ?>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Full Name <span class="text-danger">*</span></label>
                        <input type="text" name="full_name" class="form-control" value="<?php echo e($values['full_name']); ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Phone</label>
                        <input type="text" name="phone" class="form-control" value="<?php echo e($values['phone']); ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Username <span class="text-danger">*</span></label>
                        <input type="text" name="username" class="form-control" value="<?php echo e($values['username']); ?>" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Email <span class="text-danger">*</span></label>
                        <input type="email" name="email" class="form-control" value="<?php echo e($values['email']); ?>" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Role <span class="text-danger">*</span></label>
                        <select name="role" class="form-select" required>
                            <option value="admin" <?php echo $values['role']==='admin'?'selected':''; ?>>Administrator</option>
                            <option value="collector" <?php echo $values['role']==='collector'?'selected':''; ?>>Milk Collector</option>
                            <option value="accountant" <?php echo $values['role']==='accountant'?'selected':''; ?>>Accountant</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-select">
                            <option value="active" <?php echo $values['status']==='active'?'selected':''; ?>>Active</option>
                            <option value="inactive" <?php echo $values['status']==='inactive'?'selected':''; ?>>Inactive</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">New Password <span class="text-muted">(leave blank to keep)</span></label>
                        <input type="password" name="password" class="form-control" minlength="6">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Confirm New Password</label>
                        <input type="password" name="confirm_password" class="form-control" minlength="6">
                    </div>
                </div>
                <div class="mt-4 d-flex gap-2">
                    <button type="submit" class="btn btn-success"><i class="fa-solid fa-save me-2"></i>Update User</button>
                    <a href="<?php echo e($base); ?>/users/index.php" class="btn btn-light">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
