<?php
$activePage = 'collections';
require_once __DIR__ . '/../includes/auth.php';
require_role(['admin']);
require_once __DIR__ . '/../config/database.php';
$base = app_base_url();

$id = (int)($_GET['id'] ?? ($_POST['id'] ?? 0));
if ($id <= 0) { set_flash('danger', 'Invalid collection record.'); redirect($base . '/collections/index.php'); }

$stmt = $pdo->prepare("SELECT mc.*, f.full_name AS farmer_name, f.farmer_code FROM milk_collections mc JOIN farmers f ON f.id = mc.farmer_id WHERE mc.id = ? LIMIT 1");
$stmt->execute([$id]);
$row = $stmt->fetch();
if (!$row) { set_flash('danger', 'Collection record not found.'); redirect($base . '/collections/index.php'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    try {
        $stmt = $pdo->prepare('DELETE FROM milk_collections WHERE id = ?');
        $stmt->execute([$id]); // milk_quality cascades via FK
        log_activity($pdo, current_user()['id'], 'Deleted milk collection', 'Collections', 'Deleted collection #' . $id . ' (' . $row['farmer_code'] . ')');
        set_flash('success', 'Milk collection record deleted successfully.');
    } catch (Throwable $e) {
        set_flash('danger', 'Could not delete the collection record.');
    }
    redirect($base . '/collections/index.php');
}

$pageTitle = 'Delete Collection';
include __DIR__ . '/../includes/header.php';
?>
<div class="content-wrapper">
    <div class="page-header">
        <div>
            <h1 class="page-title">Delete Collection</h1>
            <p class="page-subtitle">Confirm deletion of this milk collection record.</p>
        </div>
        <div class="page-actions">
            <a href="<?php echo e($base); ?>/collections/index.php" class="btn btn-outline-secondary"><i class="fa-solid fa-arrow-left me-2"></i>Back</a>
        </div>
    </div>
    <div class="card">
        <div class="card-header"><i class="fa-solid fa-triangle-exclamation me-2 text-danger"></i>Confirm Deletion</div>
        <div class="card-body">
            <p>You are about to permanently delete this collection record:</p>
            <div class="p-3 rounded mb-3" style="background:#F8FAF8;border:1px solid #E0E6E1;">
                <div class="fw-bold"><?php echo e($row['farmer_name']); ?> (<?php echo e($row['farmer_code']); ?>)</div>
                <div class="text-muted small"><?php echo format_date($row['collection_date']); ?> &middot; <?php echo number_format((float)$row['quantity_litres'], 2); ?> L &middot; <?php echo e($currency); ?> <?php echo number_format((float)$row['total_amount'], 2); ?></div>
            </div>
            <div class="alert alert-warning"><i class="fa-solid fa-circle-info me-2"></i>This action cannot be undone. Related quality records for this collection will also be removed.</div>
            <form method="post" class="d-flex gap-2">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="id" value="<?php echo $id; ?>">
                <button type="submit" class="btn btn-danger"><i class="fa-solid fa-trash me-2"></i>Delete Record</button>
                <a href="<?php echo e($base); ?>/collections/index.php" class="btn btn-light">Cancel</a>
            </form>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
