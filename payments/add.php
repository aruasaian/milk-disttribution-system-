<?php
$pageTitle = 'Record Payment';
$activePage = 'payments';
require_once __DIR__ . '/../includes/auth.php';
require_role(['admin', 'accountant']);
require_once __DIR__ . '/../config/database.php';
$base = app_base_url();

$role = current_user()['role'] ?? '';
$farmers = $pdo->query("SELECT id, farmer_code, full_name FROM farmers WHERE status='active' ORDER BY full_name ASC")->fetchAll();

$selectedFarmerId = (int)($_GET['farmer_id'] ?? ($_POST['farmer_id'] ?? 0));
$errors = [];
$values = [
    'farmer_id' => $selectedFarmerId > 0 ? (string)$selectedFarmerId : '',
    'amount_paid' => '',
    'payment_date' => date('Y-m-d'),
    'payment_method' => 'Cash',
    'transaction_reference' => '',
    'notes' => '',
];

function farmer_payment_summary(PDO $pdo, int $farmerId): array {
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(quantity_litres),0) AS litres, COALESCE(SUM(total_amount),0) AS payable FROM milk_collections WHERE farmer_id = ? AND quality_status = 'accepted'");
    $stmt->execute([$farmerId]);
    $row = $stmt->fetch();
    $stmt2 = $pdo->prepare("SELECT COALESCE(SUM(amount_paid),0) FROM payments WHERE farmer_id = ?");
    $stmt2->execute([$farmerId]);
    $paid = (float)$stmt2->fetchColumn();
    $payable = (float)($row['payable'] ?? 0);
    $litres = (float)($row['litres'] ?? 0);
    $outstanding = max(0, $payable - $paid);
    return ['litres' => $litres, 'payable' => $payable, 'paid' => $paid, 'outstanding' => $outstanding];
}

$summary = null;
if ($selectedFarmerId > 0) {
    $summary = farmer_payment_summary($pdo, $selectedFarmerId);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    foreach ($values as $k => $v) { if (isset($_POST[$k])) $values[$k] = trim((string)$_POST[$k]); }
    $farmerId = (int)$values['farmer_id'];
    $amountPaid = (float)$values['amount_paid'];

    if ($farmerId <= 0) $errors[] = 'Please select a farmer.';
    if ($values['payment_date'] === '') $errors[] = 'Payment date is required.';
    if ($values['amount_paid'] === '' || !is_numeric($values['amount_paid']) || $amountPaid <= 0) $errors[] = 'Amount paid must be a positive number.';
    if (!in_array($values['payment_method'], ['Cash', 'M-Pesa', 'Bank Transfer'], true)) $errors[] = 'Invalid payment method.';

    if ($farmerId > 0) {
        $stmt = $pdo->prepare("SELECT id, full_name, status FROM farmers WHERE id = ? LIMIT 1");
        $stmt->execute([$farmerId]);
        $farmer = $stmt->fetch();
        if (!$farmer) $errors[] = 'Selected farmer was not found.';
    }

    $summary = $farmerId > 0 ? farmer_payment_summary($pdo, $farmerId) : null;

    $currency = get_setting($pdo, 'currency', 'KES');

    if (empty($errors) && $summary) {
        $outstanding = (float)$summary['outstanding'];
        if ($outstanding <= 0.009) {
            $errors[] = 'This farmer has no outstanding balance to pay.';
        } elseif ($amountPaid > $outstanding + 0.009) {
            if ($role !== 'admin') {
                $errors[] = 'Amount paid cannot exceed the outstanding balance (' . format_money($outstanding) . ' ' . $currency . ').';
            } elseif (empty($_POST['allow_overpay'])) {
                $errors[] = 'Amount exceeds outstanding balance. As admin, tick the override confirmation to proceed.';
            }
        }
    }

    if (empty($errors) && $values['transaction_reference'] !== '') {
        $stmt = $pdo->prepare("SELECT id FROM payments WHERE transaction_reference = ? LIMIT 1");
        $stmt->execute([$values['transaction_reference']]);
        if ($stmt->fetch()) $errors[] = 'Transaction reference already exists. Use a unique reference.';
    }
    if (empty($errors) && $farmerId > 0) {
        $stmt = $pdo->prepare("SELECT id FROM payments WHERE farmer_id = ? AND payment_date = ? AND amount_paid = ? AND payment_method = ? LIMIT 1");
        $stmt->execute([$farmerId, $values['payment_date'], $amountPaid, $values['payment_method']]);
        $dup = $stmt->fetch();
        if ($dup && $values['transaction_reference'] === '') {
            $errors[] = 'A similar payment already exists (same farmer, date, amount, method). Add a transaction reference or verify before posting.';
        }
    }

    if (empty($errors) && $summary) {
        $payable = (float)$summary['payable'];
        $alreadyPaid = (float)$summary['paid'];
        $outstandingAfter = max(0, $payable - ($alreadyPaid + $amountPaid));
        $status = 'pending';
        if ($outstandingAfter <= 0.009) $status = 'paid';
        elseif (($alreadyPaid + $amountPaid) > 0) $status = 'partial';

        $sql = "INSERT INTO payments (farmer_id, total_milk_litres, amount_payable, amount_paid, outstanding_balance, payment_date, payment_method, transaction_reference, payment_status, notes, recorded_by)
                               VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $params = [
            $farmerId,
            $summary['litres'],
            $payable,
            $amountPaid,
            $outstandingAfter,
            $values['payment_date'],
            $values['payment_method'],
            $values['transaction_reference'] !== '' ? $values['transaction_reference'] : null,
            $status,
            $values['notes'] !== '' ? $values['notes'] : null,
            current_user()['id'],
        ];
        if (function_exists('db_is_pgsql') && db_is_pgsql()) {
            $stmt = $pdo->prepare($sql . ' RETURNING id');
            $stmt->execute($params);
            $pid = (int)$stmt->fetchColumn();
        } else {
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $pid = (int)$pdo->lastInsertId();
        }
        log_activity($pdo, current_user()['id'], 'Recorded payment', 'Payments', 'Payment #' . $pid . ' for farmer #' . $farmerId . ' amount ' . number_format($amountPaid, 2));
        set_flash('success', 'Payment recorded successfully.');
        redirect($base . '/payments/index.php?farmer_id=' . $farmerId);
    }
}

include __DIR__ . '/../includes/header.php';
?>
<div class="content-wrapper">
    <div class="page-header">
        <div>
            <h1 class="page-title">Record Payment</h1>
            <p class="page-subtitle">Record a payment to a farmer based on accepted milk deliveries.</p>
        </div>
        <div class="page-actions">
            <a href="<?php echo e($base); ?>/payments/index.php" class="btn btn-outline-secondary"><i class="fa-solid fa-arrow-left me-2"></i>Back to Payments</a>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-header"><i class="fa-solid fa-calculator me-2 text-success"></i>Farmer Balance Summary</div>
                <div class="card-body">
                    <?php if ($summary): ?>
                        <div class="detail-block"><div class="detail-label">Accepted Milk</div><div class="detail-value"><?php echo number_format($summary['litres'], 2); ?> Litres</div></div>
                        <div class="detail-block"><div class="detail-label">Total Payable (<?php echo e($currency); ?>)</div><div class="detail-value"><?php echo number_format($summary['payable'], 2); ?></div></div>
                        <div class="detail-block"><div class="detail-label">Total Paid (<?php echo e($currency); ?>)</div><div class="detail-value"><?php echo number_format($summary['paid'], 2); ?></div></div>
                        <div class="detail-block mb-0"><div class="detail-label">Outstanding Balance (<?php echo e($currency); ?>)</div><div class="detail-value <?php echo $summary['outstanding'] > 0 ? 'text-danger' : 'text-success'; ?>"><?php echo number_format($summary['outstanding'], 2); ?></div></div>
                        <hr>
                        <div class="small text-muted"><i class="fa-solid fa-circle-info me-1"></i>Payable is calculated from <strong>accepted</strong> milk collections only.</div>
                    <?php else: ?>
                        <div class="text-muted">Select a farmer to view balance summary.</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <div class="col-lg-8">
            <div class="card h-100">
                <div class="card-header"><i class="fa-solid fa-money-bill-wave me-2 text-success"></i>Payment Details</div>
                <div class="card-body">
                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger"><strong>Please fix the following:</strong><ul class="mb-0 mt-2"><?php foreach ($errors as $err): ?><li><?php echo e($err); ?></li><?php endforeach; ?></ul></div>
                    <?php endif; ?>
                    <form method="post" action="">
                        <?php echo csrf_field(); ?>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Farmer <span class="text-danger">*</span></label>
                                <select name="farmer_id" class="form-select" required onchange="if(this.value) window.location.href='<?php echo e($base); ?>/payments/add.php?farmer_id=' + this.value;">
                                    <option value="">-- Select farmer --</option>
                                    <?php foreach ($farmers as $f): ?>
                                        <option value="<?php echo (int)$f['id']; ?>" <?php echo (string)$values['farmer_id'] === (string)$f['id'] ? 'selected' : ''; ?>><?php echo e($f['farmer_code'] . ' - ' . $f['full_name']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Payment Date <span class="text-danger">*</span></label>
                                <input type="date" name="payment_date" class="form-control" value="<?php echo e($values['payment_date']); ?>" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Amount Payable (<?php echo e($currency); ?>)</label>
                                <input type="text" class="form-control" value="<?php echo $summary ? number_format($summary['payable'], 2, '.', '') : '0.00'; ?>" readonly>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Amount Paid Now (<?php echo e($currency); ?>) <span class="text-danger">*</span></label>
                                <input type="number" step="0.01" min="0.01" name="amount_paid" id="amount_paid" class="form-control" value="<?php echo e($values['amount_paid']); ?>" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Outstanding After Payment (<?php echo e($currency); ?>)</label>
                                <input type="text" class="form-control" id="outstanding_balance" value="<?php echo $summary ? number_format($summary['outstanding'], 2, '.', '') : '0.00'; ?>" readonly>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Payment Method <span class="text-danger">*</span></label>
                                <select name="payment_method" class="form-select" required>
                                    <option value="Cash" <?php echo $values['payment_method'] === 'Cash' ? 'selected' : ''; ?>>Cash</option>
                                    <option value="M-Pesa" <?php echo $values['payment_method'] === 'M-Pesa' ? 'selected' : ''; ?>>M-Pesa</option>
                                    <option value="Bank Transfer" <?php echo $values['payment_method'] === 'Bank Transfer' ? 'selected' : ''; ?>>Bank Transfer</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Transaction Reference</label>
                                <input type="text" name="transaction_reference" class="form-control" value="<?php echo e($values['transaction_reference']); ?>" placeholder="e.g. M-Pesa code">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Payment Status</label>
                                <select id="payment_status" class="form-select" disabled>
                                    <option value="pending">Pending</option>
                                    <option value="partial">Partial</option>
                                    <option value="paid">Paid</option>
                                </select>
                                <div class="form-text">Status is calculated automatically.</div>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Notes</label>
                                <textarea name="notes" class="form-control" rows="2" placeholder="Optional notes"><?php echo e($values['notes']); ?></textarea>
                            </div>
                            <?php if ($role === 'admin'): ?>
                            <div class="col-12">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="allow_overpay" value="1" id="allow_overpay" <?php echo isset($_POST['allow_overpay']) ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="allow_overpay">Allow overpayment (admin override)</label>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>
                        <div class="mt-4 d-flex gap-2">
                            <button type="submit" class="btn btn-success" <?php echo ($summary && $summary['outstanding'] <= 0.009) ? 'disabled' : ''; ?>><i class="fa-solid fa-save me-2"></i>Save Payment</button>
                            <a href="<?php echo e($base); ?>/payments/index.php" class="btn btn-light">Cancel</a>
                        </div>
                        <?php if ($summary && $summary['outstanding'] <= 0.009): ?>
                            <div class="small text-muted mt-2">No outstanding balance for this farmer.</div>
                        <?php endif; ?>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const paid = document.getElementById('amount_paid');
    const balance = document.getElementById('outstanding_balance');
    const status = document.getElementById('payment_status');
    const baselineOutstanding = <?php echo $summary ? json_encode((float)$summary['outstanding']) : '0'; ?>;
    function calc() {
        const p = parseFloat(paid.value) || 0;
        const remaining = Math.max(0, baselineOutstanding - p);
        balance.value = remaining.toFixed(2);
        if (status) {
            if (p <= 0) status.value = 'pending';
            else if (p + 0.0001 < baselineOutstanding) status.value = 'partial';
            else status.value = 'paid';
        }
    }
    if (paid) { paid.addEventListener('input', calc); calc(); }
});
</script>
<?php include __DIR__ . '/../includes/footer.php'; ?>



