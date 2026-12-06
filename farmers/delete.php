<?php
$pageTitle = 'Delete Farmer';
$activePage = 'farmers';
require_once __DIR__ . '/../includes/auth.php';
require_role(['admin']);
require_once __DIR__ . '/../config/database.php';
$base = app_base_url();

$id = (int)($_GET['id'] ?? ($_POST['id'] ?? 0));
if ($id <= 0) { set_flash('danger', 'Invalid farmer.'); redirect($base . '/farmers/index.php'); }

$stmt = $pdo->prepare('SELECT * FROM farmers WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$farmer = $stmt->fetch();
if (!$farmer) { set_flash('danger', 'Farmer not found.'); redirect($base . '/farmers/index.php'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? 'deactivate';
    try {
        if ($action === 'delete') {
            // Attempt hard delete; FK constraints will protect linked records
            $stmt = $pdo->prepare('DELETE FROM farmers WHERE id = ?');
            $stmt->execute([$id]);
            log_activity($pdo, current_user()['id'], 'Deleted farmer', 'Farmers', 'Deleted farmer #' . $id . ' (' . $farmer['farmer_code'] . ')');
            set_flash('success', 'Farmer deleted successfully.');
        } else {
            $stmt = $pdo->prepare("UPDATE farmers SET status = 'inactive' WHERE id = ?");
            $stmt->execute([$id]);
            log_activity($pdo, current_user()['id'], 'Deactivated farmer', 'Farmers', 'Deactivated farmer #' . $id . ' (' . $farmer['farmer_code'] . ')');
            set_flash('success', 'Farmer deactivated successfully.');
        }
        redirect($base . '/farmers/index.php');
    } catch (Throwable $e) {
        // If hard delete fails due to FK, fall back to deactivation suggestion
        if ($action === 'delete') {
            try {
                $stmt = $pdo->prepare("UPDATE farmers SET status = 'inactive' WHERE id = ?");
                $stmt->execute([$id]);
                log_activity($pdo, current_user()['id'], 'Deactivated farmer', 'Farmers', 'Auto-deactivated farmer #' . $id . ' after delete blocked (linked records).');
                set_flash('warning', 'Farmer could not be permanently deleted because they have linked records. The farmer was deactivated instead.');
                redirect($base . '/farmers/index.php');
            } catch (Throwable $e2) {
                set_flash('danger', 'Could not delete or deactivate farmer.');
                redirect($base . '/farmers/index.php');
            }
        } else {
            set_flash('danger', 'Could not deactivate farmer.');
            redirect($base . '/farmers/index.php');
        }
    }
}

include __DIR__ . '/../includes/header.php';
?>
<div class="content-wrapper">
    <div class="page-header">
        <div>
            <h1 class="page-title">Remove Farmer</h1>
            <p class="page-subtitle">Deactivate or delete a farmer record.</p>
        </div>
        <div class="page-actions">
            <a href="<?php echo e($base); ?>/farmers/index.php" class="btn btn-outline-secondary"><i class="fa-solid fa-arrow-left me-2"></i>Back</a>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><i class="fa-solid fa-triangle-exclamation me-2 text-danger"></i>Confirm Action</div>
        <div class="card-body">
            <p class="mb-3">You are about to remove the following farmer:</p>
            <div class="p-3 rounded" style="background:#F8FAF8;border:1px solid #E0E6E1;">
                <div class="fw-bold"><?php echo e($farmer['full_name']); ?></div>
                <div class="text-muted small"><?php echo e($farmer['farmer_code']); ?> <?php if ($farmer['village']): ?> &middot; <?php echo e($farmer['village']); ?><?php endif; ?></div>
            </div>
            <div class="alert alert-warning mt-3 mb-4">
                <i class="fa-solid fa-circle-info me-2"></i>
                <strong>Recommended:</strong> Deactivate the farmer to preserve historical records. Permanent deletion is only possible when the farmer has no linked milk collections or payments.
            </div>
            <form method="post" class="d-flex gap-2 flex-wrap">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="id" value="<?php echo $id; ?>">
                <button type="submit" name="action" value="deactivate" class="btn btn-success"><i class="fa-solid fa-user-slash me-2"></i>Deactivate Farmer</button>
                <button type="submit" name="action" value="delete" class="btn btn-outline-danger" data-confirm="Permanently delete this farmer? This will fail if linked records exist."><i class="fa-solid fa-trash me-2"></i>Delete Permanently</button>
                <a href="<?php echo e($base); ?>/farmers/index.php" class="btn btn-light">Cancel</a>
            </form>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
