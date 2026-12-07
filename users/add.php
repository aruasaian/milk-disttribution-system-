<?php
$pageTitle = 'Add User';
$activePage = 'users';
require_once __DIR__ . '/../includes/auth.php';
require_role(['admin']);
require_once __DIR__ . '/../config/database.php';
$base = app_base_url();

$errors = [];
$values = [
    'full_name' => '',
    'username' => '',
    'email' => '',
    'phone' => '',
    'role' => 'collector',
    'status' => 'active',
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
    if ($password === '' || strlen($password) < 6) $errors[] = 'Password must be at least 6 characters.';
    if ($password !== $confirm) $errors[] = 'Passwords do not match.';

    if (empty($errors)) {
        $stmt = $pdo->prepare('SELECT id FROM users WHERE username = ? LIMIT 1');
        $stmt->execute([$values['username']]);
        if ($stmt->fetch()) $errors[] = 'Username already exists.';
        $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$values['email']]);
        if ($stmt->fetch()) $errors[] = 'Email already exists.';
    }

    if (empty($errors)) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $sql = 'INSERT INTO users (username, email, password_hash, full_name, role, phone, status) VALUES (?, ?, ?, ?, ?, ?, ?)';
        $params = [
            $values['username'],
            $values['email'],
            $hash,
            $values['full_name'],
            $values['role'],
            $values['phone'] !== '' ? $values['phone'] : null,
            $values['status'],
        ];
        if (function_exists('db_is_pgsql') && db_is_pgsql()) {
            $stmt = $pdo->prepare($sql . ' RETURNING id');
            $stmt->execute($params);
            $newId = (int)$stmt->fetchColumn();
        } else {
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $newId = (int)$pdo->lastInsertId();
        }
        log_activity($pdo, current_user()['id'], 'Created user', 'Users', 'Created user #' . $newId . ' (' . $values['username'] . ', ' . $values['role'] . ')');
        set_flash('success', 'User created successfully.');
        redirect($base . '/users/index.php');
    }
}

include __DIR__ . '/../includes/header.php';
?>
<div class="content-wrapper">
    <div class="page-header">
        <div>
            <h1 class="page-title">Add User</h1>
            <p class="page-subtitle">Create a new system user and assign a role.</p>
        </div>
        <div class="page-actions">
            <a href="<?php echo e($base); ?>/users/index.php" class="btn btn-outline-secondary"><i class="fa-solid fa-arrow-left me-2"></i>Back</a>
        </div>
    </div>
    <div class="card">
        <div class="card-header"><i class="fa-solid fa-user-plus me-2 text-success"></i>User Details</div>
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
                        <label class="form-label">Password <span class="text-danger">*</span></label>
                        <input type="password" name="password" class="form-control" required minlength="6">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Confirm Password <span class="text-danger">*</span></label>
                        <input type="password" name="confirm_password" class="form-control" required minlength="6">
                    </div>
                </div>
                <div class="mt-4 d-flex gap-2">
                    <button type="submit" class="btn btn-success"><i class="fa-solid fa-save me-2"></i>Create User</button>
                    <a href="<?php echo e($base); ?>/users/index.php" class="btn btn-light">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>



