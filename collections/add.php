<?php
$pageTitle = 'Record Milk Collection';
$activePage = 'collections';
require_once __DIR__ . '/../includes/auth.php';
require_role(['admin', 'collector']);
require_once __DIR__ . '/../config/database.php';
$base = app_base_url();

$defaultPrice = (float)get_setting($pdo, 'default_milk_price', '55.00');
$farmers = $pdo->query("SELECT id, farmer_code, full_name FROM farmers WHERE status='active' ORDER BY full_name ASC")->fetchAll();

$errors = [];
$values = [
    'farmer_id' => '',
    'collection_date' => date('Y-m-d'),
    'collection_time' => date('H:i'),
    'quantity_litres' => '',
    'price_per_litre' => number_format($defaultPrice, 2, '.', ''),
    'quality_status' => 'accepted',
    'remarks' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    foreach ($values as $k => $v) {
        if (isset($_POST[$k])) $values[$k] = trim((string)$_POST[$k]);
    }

    $farmerId = (int)$values['farmer_id'];
    $qty = (float)$values['quantity_litres'];
    $price = (float)$values['price_per_litre'];

    if ($farmerId <= 0) $errors[] = 'Please select a farmer.';
    if ($values['collection_date'] === '') $errors[] = 'Collection date is required.';
    if ($values['collection_time'] === '') $errors[] = 'Collection time is required.';
    if ($values['quantity_litres'] === '' || !is_numeric($values['quantity_litres']) || $qty <= 0) $errors[] = 'Quantity must be a positive number.';
    if ($qty > 500) $errors[] = 'Quantity seems too large. Please enter a value of 500 litres or less.';
    if ($values['price_per_litre'] === '' || !is_numeric($values['price_per_litre']) || $price <= 0) $errors[] = 'Price per litre must be a positive number.';
    if (!in_array($values['quality_status'], ['accepted','rejected','pending'], true)) $errors[] = 'Invalid quality status.';

    $farmer = null;
    if ($farmerId > 0) {
        $stmt = $pdo->prepare("SELECT id, full_name, status FROM farmers WHERE id = ? LIMIT 1");
        $stmt->execute([$farmerId]);
        $farmer = $stmt->fetch();
        if (!$farmer) $errors[] = 'Selected farmer was not found.';
        elseif ($farmer['status'] !== 'active') $errors[] = 'Selected farmer is inactive.';
    }

    if (empty($errors)) {
        $total = round($qty * $price, 2);
        $pdo->beginTransaction();
        try {
            $sql = "INSERT INTO milk_collections (farmer_id, collection_date, collection_time, quantity_litres, price_per_litre, total_amount, quality_status, remarks, recorded_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $params = [
                $farmerId,
                $values['collection_date'],
                $values['collection_time'],
                $qty,
                $price,
                $total,
                $values['quality_status'],
                $values['remarks'] !== '' ? $values['remarks'] : null,
                current_user()['id'],
            ];
            if (function_exists('db_is_pgsql') && db_is_pgsql()) {
                $stmt = $pdo->prepare($sql . ' RETURNING id');
                $stmt->execute($params);
                $collectionId = (int)$stmt->fetchColumn();
            } else {
                $stmt = $pdo->prepare($sql);
                $stmt->execute($params);
                $collectionId = (int)$pdo->lastInsertId();
            }

            // Create matching quality record
            $qStmt = $pdo->prepare("INSERT INTO milk_quality (collection_id, farmer_id, status, remarks, rejection_reason, inspection_date, inspected_by) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $rejectionReason = ($values['quality_status'] === 'rejected' && $values['remarks'] !== '') ? $values['remarks'] : null;
            $qStmt->execute([
                $collectionId,
                $farmerId,
                $values['quality_status'],
                $values['remarks'] !== '' ? $values['remarks'] : null,
                $rejectionReason,
                $values['collection_date'],
                current_user()['id'],
            ]);

            $pdo->commit();
            log_activity($pdo, current_user()['id'], 'Recorded milk collection', 'Collections', 'Collection #' . $collectionId . ' for farmer #' . $farmerId . ' (' . number_format($qty,2) . ' L)');
            set_flash('success', 'Milk collection recorded successfully.');
            redirect($base . '/collections/index.php');
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $errors[] = 'Failed to save collection. Please try again.';
        }
    }
}

include __DIR__ . '/../includes/header.php';
?>
<div class="content-wrapper">
    <div class="page-header">
        <div>
            <h1 class="page-title">Record Milk Collection</h1>
            <p class="page-subtitle">Capture a new milk delivery from a farmer.</p>
        </div>
        <div class="page-actions">
            <a href="<?php echo e($base); ?>/collections/index.php" class="btn btn-outline-secondary"><i class="fa-solid fa-arrow-left me-2"></i>Back to Collections</a>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><i class="fa-solid fa-bottle-droplet me-2 text-success"></i>Collection Details</div>
        <div class="card-body">
            <?php if (empty($farmers)): ?>
                <div class="alert alert-warning"><i class="fa-solid fa-triangle-exclamation me-2"></i>No active farmers found. Please <a href="<?php echo e($base); ?>/farmers/add.php" class="alert-link">register a farmer</a> first.</div>
            <?php endif; ?>
            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger"><strong>Please fix the following:</strong><ul class="mb-0 mt-2"><?php foreach ($errors as $err): ?><li><?php echo e($err); ?></li><?php endforeach; ?></ul></div>
            <?php endif; ?>

            <form method="post" action="">
                <?php echo csrf_field(); ?>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Farmer <span class="text-danger">*</span></label>
                        <select name="farmer_id" class="form-select" required>
                            <option value="">-- Select farmer --</option>
                            <?php foreach ($farmers as $f): ?>
                                <option value="<?php echo (int)$f['id']; ?>" <?php echo (string)$values['farmer_id'] === (string)$f['id'] ? 'selected' : ''; ?>>
                                    <?php echo e($f['farmer_code'] . ' - ' . $f['full_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Collection Date <span class="text-danger">*</span></label>
                        <input type="date" name="collection_date" class="form-control" value="<?php echo e($values['collection_date']); ?>" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Collection Time <span class="text-danger">*</span></label>
                        <input type="time" name="collection_time" class="form-control" value="<?php echo e($values['collection_time']); ?>" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Quantity (Litres) <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" min="0.01" name="quantity_litres" id="quantity_litres" class="form-control" value="<?php echo e($values['quantity_litres']); ?>" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Price Per Litre (<?php echo e($currency); ?>) <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" min="0.01" name="price_per_litre" id="price_per_litre" class="form-control" value="<?php echo e($values['price_per_litre']); ?>" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Total Amount (<?php echo e($currency); ?>)</label>
                        <input type="number" step="0.01" name="total_amount_display" id="total_amount" class="form-control" value="" readonly>
                        <div class="form-text">Calculated automatically (Quantity Ã— Price).</div>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Milk Quality Status</label>
                        <select name="quality_status" class="form-select">
                            <option value="accepted" <?php echo $values['quality_status']==='accepted'?'selected':''; ?>>Accepted</option>
                            <option value="pending" <?php echo $values['quality_status']==='pending'?'selected':''; ?>>Pending</option>
                            <option value="rejected" <?php echo $values['quality_status']==='rejected'?'selected':''; ?>>Rejected</option>
                        </select>
                        <div class="form-text">Rejected milk will not be included in payable amounts.</div>
                    </div>
                    <div class="col-md-8">
                        <label class="form-label">Remarks / Rejection Reason</label>
                        <input type="text" name="remarks" class="form-control" value="<?php echo e($values['remarks']); ?>" placeholder="Optional notes (e.g. reason for rejection)">
                    </div>
                </div>
                <div class="mt-4 d-flex gap-2">
                    <button type="submit" class="btn btn-success"><i class="fa-solid fa-save me-2"></i>Save Collection</button>
                    <a href="<?php echo e($base); ?>/collections/index.php" class="btn btn-light">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function(){
    const q = document.getElementById('quantity_litres');
    const p = document.getElementById('price_per_litre');
    const t = document.getElementById('total_amount');
    function calc(){ if(!q||!p||!t) return; const qty=parseFloat(q.value)||0; const pr=parseFloat(p.value)||0; t.value = (qty*pr).toFixed(2); }
    if(q) q.addEventListener('input', calc);
    if(p) p.addEventListener('input', calc);
    calc();
});
</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>



