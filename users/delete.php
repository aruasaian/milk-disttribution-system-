<?php
$activePage = 'users';
require_once __DIR__ . '/../includes/auth.php';
require_role(['admin']);
require_once __DIR__ . '/../config/database.php';
$base = app_base_url();

$id = (int)($_GET['id'] ?? ($_POST['id'] ?? 0));
if ($id <= 0) { set_flash('danger', 'Invalid user.'); redirect($base . '/users/index.php'); }

$stmt = $pdo->prepare('SELECT id, username, full_name, role, status FROM users WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$userRow = $stmt->fetch();
if (!$userRow) { set_flash('danger', 'User not found.'); redirect($base . '/users/index.php'); }

if ((int)$userRow['id'] === (int)current_user()['id']) {
    set_flash('danger', 'You cannot deactivate your own account.');
    redirect($base . '/users/index.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $stmt = $pdo->prepare("UPDATE users SET status = 'inactive' WHERE id = ?");
    $stmt->execute([$id]);
    log_activity($pdo, current_user()['id'], 'Deactivated user', 'Users', 'Deactivated user #' . $id . ' (' . $userRow['username'] . ')');
    set_flash('success', 'User deactivated successfully.');
    redirect($base . '/users/index.php');
}

$pageTitle = 'Deactivate User';
include __DIR__ . '/../includes/header.php';
?>
<div class="content-wrapper">
    <div class="page-header">
        <div>
            <h1 class="page-title">Deactivate User</h1>
            <p class="page-subtitle">Disable access for this user account.</p>
        </div>
        <div class="page-actions">
            <a href="<?php echo e($base); ?>/users/index.php" class="btn btn-outline-secondary"><i class="fa-solid fa-arrow-left me-2"></i>Back</a>
        </div>
    </div>
    <div class="card">
        <div class="card-header"><i class="fa-solid fa-triangle-exclamation me-2 text-danger"></i>Confirm Deactivation</div>
        <div class="card-body">
            <p>You are about to deactivate the following user:</p>
            <div class="p-3 rounded mb-3" style="background:#F8FAF8;border:1px solid #E0E6E1;">
                <div class="fw-bold"><?php echo e($userRow['full_name']); ?></div>
                <div class="text-muted small"><?php echo e($userRow['username']); ?> &middot; <?php echo e(role_label($userRow['role'])); ?></div>
            </div>
            <div class="alert alert-warning"><i class="fa-solid fa-circle-info me-2"></i>The user will no longer be able to log in. You can reactivate the account later from the Edit User page.</div>
            <form method="post" class="d-flex gap-2">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="id" value="<?php echo $id; ?>">
                <button type="submit" class="btn btn-danger"><i class="fa-solid fa-user-slash me-2"></i>Deactivate User</button>
                <a href="<?php echo e($base); ?>/users/index.php" class="btn btn-light">Cancel</a>
            </form>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
