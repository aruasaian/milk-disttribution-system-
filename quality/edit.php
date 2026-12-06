<?php
$pageTitle = 'Update Quality Record';
$activePage = 'quality';
require_once __DIR__ . '/../includes/auth.php';
require_role(['admin', 'collector']);
require_once __DIR__ . '/../config/database.php';
$base = app_base_url();

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) { set_flash('danger', 'Invalid quality record.'); redirect($base . '/quality/index.php'); }

$stmt = $pdo->prepare("SELECT q.*, f.full_name AS farmer_name, f.farmer_code, mc.collection_date, mc.collection_time, mc.quantity_litres
                       FROM milk_quality q
                       JOIN farmers f ON f.id = q.farmer_id
                       JOIN milk_collections mc ON mc.id = q.collection_id
                       WHERE q.id = ? LIMIT 1");
$stmt->execute([$id]);
$record = $stmt->fetch();
if (!$record) { set_flash('danger', 'Quality record not found.'); redirect($base . '/quality/index.php'); }

$errors = [];
$values = [
    'status' => $record['status'],
    'remarks' => $record['remarks'] ?? '',
    'rejection_reason' => $record['rejection_reason'] ?? '',
    'inspection_date' => $record['inspection_date'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    foreach ($values as $k => $v) { if (isset($_POST[$k])) $values[$k] = trim((string)$_POST[$k]); }

    if (!in_array($values['status'], ['accepted', 'rejected', 'pending'], true)) $errors[] = 'Invalid status.';
    if ($values['inspection_date'] === '') $errors[] = 'Inspection date is required.';
    if ($values['status'] === 'rejected' && $values['rejection_reason'] === '') $errors[] = 'Please provide a reason for rejection.';

    if (empty($errors)) {
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare("UPDATE milk_quality SET status=?, remarks=?, rejection_reason=?, inspection_date=?, inspected_by=? WHERE id=?");
            $stmt->execute([
                $values['status'],
                $values['remarks'] !== '' ? $values['remarks'] : null,
                $values['status'] === 'rejected' ? ($values['rejection_reason'] !== '' ? $values['rejection_reason'] : null) : null,
                $values['inspection_date'],
                current_user()['id'],
                $id,
            ]);
            // Sync collection status
            $stmt = $pdo->prepare("UPDATE milk_collections SET quality_status=?, remarks=? WHERE id=?");
            $syncRemarks = $values['remarks'];
            if ($values['status'] === 'rejected' && $values['rejection_reason'] !== '') $syncRemarks = $values['rejection_reason'];
            $stmt->execute([$values['status'], $syncRemarks !== '' ? $syncRemarks : null, $record['collection_id']]);

            $pdo->commit();
            log_activity($pdo, current_user()['id'], 'Updated milk quality', 'Quality', 'Updated quality record #' . $id . ' to ' . $values['status']);
            set_flash('success', 'Milk quality record updated successfully.');
            redirect($base . '/quality/index.php');
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $errors[] = 'Failed to update quality record.';
        }
    }
}

include __DIR__ . '/../includes/header.php';
?>
<div class="content-wrapper">
    <div class="page-header">
        <div>
            <h1 class="page-title">Update Quality Record</h1>
            <p class="page-subtitle">Review and update the quality status for this milk collection.</p>
        </div>
        <div class="page-actions">
            <a href="<?php echo e($base); ?>/quality/index.php" class="btn btn-outline-secondary"><i class="fa-solid fa-arrow-left me-2"></i>Back</a>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-header"><i class="fa-solid fa-circle-info me-2 text-success"></i>Collection Info</div>
                <div class="card-body">
                    <div class="detail-block"><div class="detail-label">Farmer</div><div class="detail-value"><?php echo e($record['farmer_name']); ?></div><div class="small text-muted"><?php echo e($record['farmer_code']); ?></div></div>
                    <div class="detail-block"><div class="detail-label">Collection Date</div><div class="detail-value"><?php echo format_date($record['collection_date']); ?> <?php echo e(date('h:i A', strtotime($record['collection_time']))); ?></div></div>
                    <div class="detail-block"><div class="detail-label">Quantity</div><div class="detail-value"><?php echo number_format((float)$record['quantity_litres'], 2); ?> Litres</div></div>
                    <div class="detail-block mb-0"><div class="detail-label">Current Status</div><div class="detail-value"><?php echo status_badge($record['status']); ?></div></div>
                </div>
            </div>
        </div>
        <div class="col-lg-8">
            <div class="card h-100">
                <div class="card-header"><i class="fa-solid fa-vial-circle-check me-2 text-success"></i>Quality Assessment</div>
                <div class="card-body">
                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger"><strong>Please fix the following:</strong><ul class="mb-0 mt-2"><?php foreach ($errors as $err): ?><li><?php echo e($err); ?></li><?php endforeach; ?></ul></div>
                    <?php endif; ?>
                    <form method="post">
                        <?php echo csrf_field(); ?>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Quality Status <span class="text-danger">*</span></label>
                                <select name="status" class="form-select" required>
                                    <option value="accepted" <?php echo $values['status'] === 'accepted' ? 'selected' : ''; ?>>Accepted</option>
                                    <option value="pending" <?php echo $values['status'] === 'pending' ? 'selected' : ''; ?>>Pending Inspection</option>
                                    <option value="rejected" <?php echo $values['status'] === 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Inspection Date <span class="text-danger">*</span></label>
                                <input type="date" name="inspection_date" class="form-control" value="<?php echo e($values['inspection_date']); ?>" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Remarks</label>
                                <textarea name="remarks" class="form-control" rows="3" placeholder="Optional inspection notes"><?php echo e($values['remarks']); ?></textarea>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Reason for Rejection <span class="text-muted">(required if rejected)</span></label>
                                <textarea name="rejection_reason" class="form-control" rows="3" placeholder="e.g. Sour smell, adulteration, low density"><?php echo e($values['rejection_reason']); ?></textarea>
                            </div>
                        </div>
                        <div class="alert alert-info mt-3 mb-0">
                            <i class="fa-solid fa-circle-info me-2"></i>Rejected milk will not be included in farmer payable amounts.
                        </div>
                        <div class="mt-4 d-flex gap-2">
                            <button type="submit" class="btn btn-success"><i class="fa-solid fa-save me-2"></i>Update Quality</button>
                            <a href="<?php echo e($base); ?>/quality/index.php" class="btn btn-light">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
