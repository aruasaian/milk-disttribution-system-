<?php
$pageTitle = 'Payments';
$activePage = 'payments';
require_once __DIR__ . '/../includes/auth.php';
require_login();
require_once __DIR__ . '/../config/database.php';
$base = app_base_url();

$role = current_user()['role'] ?? '';
$canManage = in_array($role, ['admin', 'accountant'], true);

$q = trim($_GET['q'] ?? '');
$status = trim($_GET['status'] ?? '');
$date_from = trim($_GET['date_from'] ?? '');
$date_to = trim($_GET['date_to'] ?? '');
$farmer_id = (int)($_GET['farmer_id'] ?? 0);

// Farmer balances summary
$balanceSql = "SELECT f.id, f.farmer_code, f.full_name, f.phone,
    COALESCE(SUM(CASE WHEN mc.quality_status = 'accepted' THEN mc.quantity_litres ELSE 0 END),0) AS total_litres,
    COALESCE(SUM(CASE WHEN mc.quality_status = 'accepted' THEN mc.total_amount ELSE 0 END),0) AS total_payable,
    COALESCE((SELECT SUM(p.amount_paid) FROM payments p WHERE p.farmer_id = f.id),0) AS total_paid
    FROM farmers f
    LEFT JOIN milk_collections mc ON mc.farmer_id = f.id
    WHERE f.status = 'active'";
$bParams = [];
if ($q !== '') { $balanceSql .= " AND (LOWER(f.full_name) LIKE LOWER(?) OR LOWER(f.farmer_code) LIKE LOWER(?))"; $like = '%' . $q . '%'; $bParams[] = $like; $bParams[] = $like; }
if ($farmer_id > 0) { $balanceSql .= " AND f.id = ?"; $bParams[] = $farmer_id; }
$balanceSql .= " GROUP BY f.id, f.farmer_code, f.full_name, f.phone ORDER BY f.full_name ASC";
$bstmt = $pdo->prepare($balanceSql);
$bstmt->execute($bParams);
$balances = $bstmt->fetchAll();

// Recent payments
$payWhere = [];
$payParams = [];
if ($q !== '') { $payWhere[] = "(LOWER(f.full_name) LIKE LOWER(?) OR LOWER(f.farmer_code) LIKE LOWER(?))"; $like = '%' . $q . '%'; $payParams[] = $like; $payParams[] = $like; }
if ($farmer_id > 0) { $payWhere[] = "p.farmer_id = ?"; $payParams[] = $farmer_id; }
if (in_array($status, ['paid','partial','pending'], true)) { $payWhere[] = "p.payment_status = ?"; $payParams[] = $status; }
if ($date_from !== '') { $payWhere[] = "p.payment_date >= ?"; $payParams[] = $date_from; }
if ($date_to !== '') { $payWhere[] = "p.payment_date <= ?"; $payParams[] = $date_to; }

$paySql = "SELECT p.*, f.full_name AS farmer_name, f.farmer_code, u.full_name AS recorded_by_name
           FROM payments p
           JOIN farmers f ON f.id = p.farmer_id
           LEFT JOIN users u ON u.id = p.recorded_by";
if ($payWhere) $paySql .= " WHERE " . implode(' AND ', $payWhere);
$paySql .= " ORDER BY p.payment_date DESC, p.id DESC LIMIT 50";
$pstmt = $pdo->prepare($paySql);
$pstmt->execute($payParams);
$payments = $pstmt->fetchAll();

$sumPayable = 0; $sumPaid = 0; $sumOutstanding = 0;
foreach ($balances as $b) {
    $sumPayable += (float)$b['total_payable'];
    $sumPaid += (float)$b['total_paid'];
    $out = max(0, (float)$b['total_payable'] - (float)$b['total_paid']);
    $sumOutstanding += $out;
}

$farmersList = $pdo->query("SELECT id, farmer_code, full_name FROM farmers WHERE status='active' ORDER BY full_name ASC")->fetchAll();

include __DIR__ . '/../includes/header.php';
?>
<div class="content-wrapper">
    <div class="page-header">
        <div>
            <h1 class="page-title">Payments</h1>
            <p class="page-subtitle">Manage farmer payments, balances, and payment history.</p>
        </div>
        <div class="page-actions">
            <?php if ($canManage): ?>
            <a href="<?php echo e($base); ?>/payments/add.php" class="btn btn-success"><i class="fa-solid fa-plus me-2"></i>Record Payment</a>
            <?php endif; ?>
            <a href="<?php echo e($base); ?>/payments/history.php" class="btn btn-outline-success"><i class="fa-solid fa-clock-rotate-left me-2"></i>Payment History</a>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-4"><div class="stat-card"><div><div class="stat-label">Total Payable (Accepted Milk)</div><div class="stat-value" style="font-size:22px;"><?php echo e($currency); ?> <?php echo number_format($sumPayable, 2); ?></div></div><div class="stat-icon green"><i class="fa-solid fa-calculator"></i></div></div></div>
        <div class="col-md-4"><div class="stat-card"><div><div class="stat-label">Total Paid</div><div class="stat-value" style="font-size:22px;"><?php echo e($currency); ?> <?php echo number_format($sumPaid, 2); ?></div></div><div class="stat-icon dark"><i class="fa-solid fa-money-bill-wave"></i></div></div></div>
        <div class="col-md-4"><div class="stat-card"><div><div class="stat-label">Outstanding Balance</div><div class="stat-value" style="font-size:22px;"><?php echo e($currency); ?> <?php echo number_format($sumOutstanding, 2); ?></div></div><div class="stat-icon warn"><i class="fa-solid fa-scale-balanced"></i></div></div></div>
    </div>

    <div class="filter-bar">
        <form method="get" class="row g-3 align-items-end">
            <div class="col-md-3">
                <label class="form-label">Search Farmer</label>
                <input type="text" name="q" class="form-control" placeholder="Name or code..." value="<?php echo e($q); ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label">Farmer</label>
                <select name="farmer_id" class="form-select">
                    <option value="">All farmers</option>
                    <?php foreach ($farmersList as $f): ?>
                        <option value="<?php echo (int)$f['id']; ?>" <?php echo $farmer_id === (int)$f['id'] ? 'selected' : ''; ?>><?php echo e($f['farmer_code'] . ' - ' . $f['full_name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">Payment Status</label>
                <select name="status" class="form-select">
                    <option value="">All</option>
                    <option value="paid" <?php echo $status==='paid'?'selected':''; ?>>Paid</option>
                    <option value="partial" <?php echo $status==='partial'?'selected':''; ?>>Partial</option>
                    <option value="pending" <?php echo $status==='pending'?'selected':''; ?>>Pending</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">From</label>
                <input type="date" name="date_from" class="form-control" value="<?php echo e($date_from); ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label">To</label>
                <input type="date" name="date_to" class="form-control" value="<?php echo e($date_to); ?>">
            </div>
            <div class="col-12 d-flex gap-2">
                <button type="submit" class="btn btn-success"><i class="fa-solid fa-filter me-2"></i>Apply</button>
                <a href="<?php echo e($base); ?>/payments/index.php" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>

    <div class="card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <div><i class="fa-solid fa-scale-balanced me-2 text-success"></i>Farmer Balances</div>
            <span class="text-muted small"><?php echo count($balances); ?> farmer(s)</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Farmer</th>
                        <th>Accepted Milk (L)</th>
                        <th>Payable (<?php echo e($currency); ?>)</th>
                        <th>Paid (<?php echo e($currency); ?>)</th>
                        <th>Outstanding (<?php echo e($currency); ?>)</th>
                        <th>Status</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($balances)): ?>
                    <tr><td colspan="7" class="text-center text-muted py-4">No farmers found.</td></tr>
                <?php else: foreach ($balances as $b): 
                    $out = max(0, (float)$b['total_payable'] - (float)$b['total_paid']);
                    $payable = (float)$b['total_payable'];
                    $paid = (float)$b['total_paid'];
                    if ($payable <= 0 && $paid <= 0) { $st = 'pending'; $stLabel = 'No deliveries'; $stClass = 'secondary'; }
                    elseif ($out <= 0.009) { $st = 'paid'; $stLabel = 'Paid'; $stClass = 'success'; }
                    elseif ($paid > 0) { $st = 'partial'; $stLabel = 'Partial'; $stClass = 'warning'; }
                    else { $st = 'pending'; $stLabel = 'Pending'; $stClass = 'secondary'; }
                ?>
                    <tr>
                        <td>
                            <div class="fw-semibold"><?php echo e($b['full_name']); ?></div>
                            <div class="small text-muted"><?php echo e($b['farmer_code']); ?></div>
                        </td>
                        <td><?php echo number_format((float)$b['total_litres'], 2); ?></td>
                        <td><?php echo number_format($payable, 2); ?></td>
                        <td><?php echo number_format($paid, 2); ?></td>
                        <td class="fw-semibold <?php echo $out > 0 ? 'text-danger' : 'text-success'; ?>"><?php echo number_format($out, 2); ?></td>
                        <td><span class="badge badge-status bg-<?php echo $stClass; ?>"><?php echo e($stLabel); ?></span></td>
                        <td class="text-end">
                            <div class="btn-group btn-group-sm">
                                <a class="btn btn-outline-secondary" href="<?php echo e($base); ?>/payments/history.php?farmer_id=<?php echo (int)$b['id']; ?>" title="History"><i class="fa-solid fa-clock-rotate-left"></i></a>
                                <?php if ($canManage): ?>
                                <a class="btn btn-outline-success" href="<?php echo e($base); ?>/payments/add.php?farmer_id=<?php echo (int)$b['id']; ?>" title="Record Payment"><i class="fa-solid fa-plus"></i></a>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <div><i class="fa-solid fa-receipt me-2 text-success"></i>Recent Payment Transactions</div>
            <a href="<?php echo e($base); ?>/payments/history.php" class="btn btn-sm btn-outline-success">View Full History</a>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Farmer</th>
                        <th>Payable</th>
                        <th>Paid</th>
                        <th>Balance</th>
                        <th>Method</th>
                        <th>Reference</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($payments)): ?>
                    <tr><td colspan="8" class="text-center text-muted py-4">No payment records found.</td></tr>
                <?php else: foreach ($payments as $p): ?>
                    <tr>
                        <td><?php echo format_date($p['payment_date']); ?></td>
                        <td><div class="fw-semibold"><?php echo e($p['farmer_name']); ?></div><div class="small text-muted"><?php echo e($p['farmer_code']); ?></div></td>
                        <td><?php echo number_format((float)$p['amount_payable'], 2); ?></td>
                        <td><?php echo number_format((float)$p['amount_paid'], 2); ?></td>
                        <td><?php echo number_format((float)$p['outstanding_balance'], 2); ?></td>
                        <td><?php echo e($p['payment_method']); ?></td>
                        <td><?php echo e($p['transaction_reference'] ?: '-'); ?></td>
                        <td><?php echo status_badge($p['payment_status']); ?></td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>


