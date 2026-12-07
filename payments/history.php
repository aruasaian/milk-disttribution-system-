<?php
$pageTitle = 'Payment History';
$activePage = 'payments';
require_once __DIR__ . '/../includes/auth.php';
require_login();
require_once __DIR__ . '/../config/database.php';
$base = app_base_url();

$q = trim($_GET['q'] ?? '');
$farmer_id = (int)($_GET['farmer_id'] ?? 0);
$status = trim($_GET['status'] ?? '');
$method = trim($_GET['method'] ?? '');
$date_from = trim($_GET['date_from'] ?? '');
$date_to = trim($_GET['date_to'] ?? '');

$where = [];
$params = [];
if ($q !== '') { $where[] = "(LOWER(f.full_name) LIKE LOWER(?) OR LOWER(f.farmer_code) LIKE LOWER(?) OR LOWER(p.transaction_reference) LIKE LOWER(?))"; $like = '%' . $q . '%'; array_push($params, $like, $like, $like); }
if ($farmer_id > 0) { $where[] = "p.farmer_id = ?"; $params[] = $farmer_id; }
if (in_array($status, ['paid', 'partial', 'pending'], true)) { $where[] = "p.payment_status = ?"; $params[] = $status; }
if (in_array($method, ['Cash', 'M-Pesa', 'Bank Transfer'], true)) { $where[] = "p.payment_method = ?"; $params[] = $method; }
if ($date_from !== '') { $where[] = "p.payment_date >= ?"; $params[] = $date_from; }
if ($date_to !== '') { $where[] = "p.payment_date <= ?"; $params[] = $date_to; }

$sql = "SELECT p.*, f.full_name AS farmer_name, f.farmer_code, u.full_name AS recorded_by_name
        FROM payments p
        JOIN farmers f ON f.id = p.farmer_id
        LEFT JOIN users u ON u.id = p.recorded_by";
if ($where) $sql .= " WHERE " . implode(' AND ', $where);
$sql .= " ORDER BY p.payment_date DESC, p.id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$payments = $stmt->fetchAll();

$farmers = $pdo->query("SELECT id, farmer_code, full_name FROM farmers ORDER BY full_name ASC")->fetchAll();

$totalPaid = 0.0; $totalPayable = 0.0;
foreach ($payments as $p) { $totalPaid += (float)$p['amount_paid']; $totalPayable += (float)$p['amount_payable']; }

include __DIR__ . '/../includes/header.php';
?>
<div class="content-wrapper">
    <div class="page-header">
        <div>
            <h1 class="page-title">Payment History</h1>
            <p class="page-subtitle">View and filter all recorded payment transactions.</p>
        </div>
        <div class="page-actions">
            <a href="<?php echo e($base); ?>/payments/index.php" class="btn btn-outline-secondary"><i class="fa-solid fa-arrow-left me-2"></i>Back to Payments</a>
        </div>
    </div>

    <div class="filter-bar">
        <form method="get" class="row g-3 align-items-end">
            <div class="col-md-3">
                <label class="form-label">Search</label>
                <input type="text" name="q" class="form-control" placeholder="Farmer or reference..." value="<?php echo e($q); ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label">Farmer</label>
                <select name="farmer_id" class="form-select">
                    <option value="">All farmers</option>
                    <?php foreach ($farmers as $f): ?>
                        <option value="<?php echo (int)$f['id']; ?>" <?php echo $farmer_id === (int)$f['id'] ? 'selected' : ''; ?>><?php echo e($f['farmer_code'] . ' - ' . $f['full_name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">Status</label>
                <select name="status" class="form-select">
                    <option value="">All</option>
                    <option value="paid" <?php echo $status === 'paid' ? 'selected' : ''; ?>>Paid</option>
                    <option value="partial" <?php echo $status === 'partial' ? 'selected' : ''; ?>>Partial</option>
                    <option value="pending" <?php echo $status === 'pending' ? 'selected' : ''; ?>>Pending</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">Method</label>
                <select name="method" class="form-select">
                    <option value="">All</option>
                    <option value="Cash" <?php echo $method === 'Cash' ? 'selected' : ''; ?>>Cash</option>
                    <option value="M-Pesa" <?php echo $method === 'M-Pesa' ? 'selected' : ''; ?>>M-Pesa</option>
                    <option value="Bank Transfer" <?php echo $method === 'Bank Transfer' ? 'selected' : ''; ?>>Bank Transfer</option>
                </select>
            </div>
            <div class="col-md-1">
                <label class="form-label">From</label>
                <input type="date" name="date_from" class="form-control" value="<?php echo e($date_from); ?>">
            </div>
            <div class="col-md-1">
                <label class="form-label">To</label>
                <input type="date" name="date_to" class="form-control" value="<?php echo e($date_to); ?>">
            </div>
            <div class="col-12 d-flex gap-2">
                <button type="submit" class="btn btn-success"><i class="fa-solid fa-filter me-2"></i>Filter</button>
                <a href="<?php echo e($base); ?>/payments/history.php" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-4"><div class="stat-card"><div><div class="stat-label">Transactions</div><div class="stat-value" style="font-size:24px;"><?php echo count($payments); ?></div></div><div class="stat-icon green"><i class="fa-solid fa-receipt"></i></div></div></div>
        <div class="col-md-4"><div class="stat-card"><div><div class="stat-label">Total Payable (<?php echo e($currency); ?>)</div><div class="stat-value" style="font-size:22px;"><?php echo number_format($totalPayable, 2); ?></div></div><div class="stat-icon dark"><i class="fa-solid fa-file-invoice"></i></div></div></div>
        <div class="col-md-4"><div class="stat-card"><div><div class="stat-label">Total Paid (<?php echo e($currency); ?>)</div><div class="stat-value" style="font-size:22px;"><?php echo number_format($totalPaid, 2); ?></div></div><div class="stat-icon soft"><i class="fa-solid fa-money-bill-wave"></i></div></div></div>
    </div>

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <div><i class="fa-solid fa-clock-rotate-left me-2 text-success"></i>Payment Transactions</div>
            <span class="text-muted small"><?php echo count($payments); ?> record(s)</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Date</th>
                        <th>Farmer</th>
                        <th>Total Milk (L)</th>
                        <th>Payable</th>
                        <th>Paid</th>
                        <th>Balance</th>
                        <th>Method</th>
                        <th>Reference</th>
                        <th>Status</th>
                        <th>Recorded By</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($payments)): ?>
                    <tr><td colspan="11" class="text-center text-muted py-4">No payment records found.</td></tr>
                <?php else: foreach ($payments as $i => $p): ?>
                    <tr>
                        <td><?php echo $i + 1; ?></td>
                        <td><?php echo format_date($p['payment_date']); ?></td>
                        <td><div class="fw-semibold"><?php echo e($p['farmer_name']); ?></div><div class="small text-muted"><?php echo e($p['farmer_code']); ?></div></td>
                        <td><?php echo number_format((float)$p['total_milk_litres'], 2); ?></td>
                        <td><?php echo number_format((float)$p['amount_payable'], 2); ?></td>
                        <td><?php echo number_format((float)$p['amount_paid'], 2); ?></td>
                        <td><?php echo number_format((float)$p['outstanding_balance'], 2); ?></td>
                        <td><?php echo e($p['payment_method']); ?></td>
                        <td><?php echo e($p['transaction_reference'] ?: '-'); ?></td>
                        <td><?php echo status_badge($p['payment_status']); ?></td>
                        <td><?php echo e($p['recorded_by_name'] ?: '-'); ?></td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>


