<?php
$pageTitle = 'Payment Report';
$activePage = 'reports';
require_once __DIR__ . '/../includes/auth.php';
require_login();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/_helpers.php';
$base = app_base_url();

$date_from = trim($_GET['date_from'] ?? date('Y-m-01'));
$date_to = trim($_GET['date_to'] ?? date('Y-m-d'));
$method = trim($_GET['method'] ?? '');
$status = trim($_GET['status'] ?? '');

$where = [];
$params = [];
if ($date_from !== '') { $where[] = "p.payment_date >= ?"; $params[] = $date_from; }
if ($date_to !== '') { $where[] = "p.payment_date <= ?"; $params[] = $date_to; }
if (in_array($method, ['Cash', 'M-Pesa', 'Bank Transfer'], true)) { $where[] = "p.payment_method = ?"; $params[] = $method; }
if (in_array($status, ['paid', 'partial', 'pending'], true)) { $where[] = "p.payment_status = ?"; $params[] = $status; }

$sql = "SELECT p.*, f.full_name AS farmer_name, f.farmer_code, u.full_name AS recorded_by_name
        FROM payments p
        JOIN farmers f ON f.id = p.farmer_id
        LEFT JOIN users u ON u.id = p.recorded_by";
if ($where) $sql .= " WHERE " . implode(' AND ', $where);
$sql .= " ORDER BY p.payment_date DESC, p.id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$totalPayable = 0; $totalPaid = 0; $totalBalance = 0;
foreach ($rows as $r) { $totalPayable += (float)$r['amount_payable']; $totalPaid += (float)$r['amount_paid']; $totalBalance += (float)$r['outstanding_balance']; }

$exportHeaders = ['Payment Date','Farmer Code','Farmer Name','Total Milk (L)','Amount Payable','Amount Paid','Outstanding Balance','Method','Reference','Status','Recorded By'];
$exportRows = [];
foreach ($rows as $r) {
    $exportRows[] = [$r['payment_date'], $r['farmer_code'], $r['farmer_name'], $r['total_milk_litres'], $r['amount_payable'], $r['amount_paid'], $r['outstanding_balance'], $r['payment_method'], $r['transaction_reference'], $r['payment_status'], $r['recorded_by_name']];
}
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    csv_output('payment_report_' . $date_from . '_to_' . $date_to . '.csv', $exportHeaders, $exportRows);
}
if (isset($_GET['export']) && $_GET['export'] === 'gsheets') {
    google_sheets_export($pdo, 'Payment Report (' . $date_from . ' to ' . $date_to . ')', $exportHeaders, $exportRows);
    redirect($base . '/reports/payments.php?date_from=' . urlencode($date_from) . '&date_to=' . urlencode($date_to) . '&method=' . urlencode($method) . '&status=' . urlencode($status));
}

include __DIR__ . '/../includes/header.php';
?>
<div class="content-wrapper">
    <div class="page-header">
        <div>
            <h1 class="page-title">Payment Report</h1>
            <p class="page-subtitle">Period: <?php echo format_date($date_from); ?> to <?php echo format_date($date_to); ?></p>
        </div>
        <div class="page-actions no-print">
            <a href="<?php echo e($base); ?>/reports/index.php" class="btn btn-outline-secondary"><i class="fa-solid fa-arrow-left me-2"></i>Back</a>
            <a href="<?php echo e($base); ?>/reports/payments.php?date_from=<?php echo urlencode($date_from); ?>&date_to=<?php echo urlencode($date_to); ?>&method=<?php echo urlencode($method); ?>&status=<?php echo urlencode($status); ?>&export=csv" class="btn btn-outline-success"><i class="fa-solid fa-file-csv me-2"></i>Export CSV</a>
            <a href="<?php echo e($base); ?>/reports/payments.php?date_from=<?php echo urlencode($date_from); ?>&date_to=<?php echo urlencode($date_to); ?>&method=<?php echo urlencode($method); ?>&status=<?php echo urlencode($status); ?>&export=gsheets" class="btn btn-outline-secondary"><i class="fa-solid fa-table me-2"></i>Send to Google Sheets</a>
            <button class="btn btn-success" onclick="window.print()"><i class="fa-solid fa-print me-2"></i>Print / Save PDF</button>
        </div>
    </div>

    <div class="filter-bar no-print">
        <form method="get" class="row g-3 align-items-end">
            <div class="col-md-2"><label class="form-label">From</label><input type="date" name="date_from" class="form-control" value="<?php echo e($date_from); ?>"></div>
            <div class="col-md-2"><label class="form-label">To</label><input type="date" name="date_to" class="form-control" value="<?php echo e($date_to); ?>"></div>
            <div class="col-md-3"><label class="form-label">Method</label><select name="method" class="form-select"><option value="">All</option><option value="Cash" <?php echo $method==='Cash'?'selected':''; ?>>Cash</option><option value="M-Pesa" <?php echo $method==='M-Pesa'?'selected':''; ?>>M-Pesa</option><option value="Bank Transfer" <?php echo $method==='Bank Transfer'?'selected':''; ?>>Bank Transfer</option></select></div>
            <div class="col-md-3"><label class="form-label">Status</label><select name="status" class="form-select"><option value="">All</option><option value="paid" <?php echo $status==='paid'?'selected':''; ?>>Paid</option><option value="partial" <?php echo $status==='partial'?'selected':''; ?>>Partial</option><option value="pending" <?php echo $status==='pending'?'selected':''; ?>>Pending</option></select></div>
            <div class="col-md-2"><button type="submit" class="btn btn-success w-100">Generate</button></div>
        </form>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-3"><div class="stat-card"><div><div class="stat-label">Transactions</div><div class="stat-value" style="font-size:24px;"><?php echo count($rows); ?></div></div><div class="stat-icon green"><i class="fa-solid fa-receipt"></i></div></div></div>
        <div class="col-md-3"><div class="stat-card"><div><div class="stat-label">Total Payable (<?php echo e($currency); ?>)</div><div class="stat-value" style="font-size:20px;"><?php echo number_format($totalPayable, 2); ?></div></div><div class="stat-icon dark"><i class="fa-solid fa-file-invoice"></i></div></div></div>
        <div class="col-md-3"><div class="stat-card"><div><div class="stat-label">Total Paid (<?php echo e($currency); ?>)</div><div class="stat-value" style="font-size:20px;"><?php echo number_format($totalPaid, 2); ?></div></div><div class="stat-icon soft"><i class="fa-solid fa-money-bill-wave"></i></div></div></div>
        <div class="col-md-3"><div class="stat-card"><div><div class="stat-label">Outstanding (<?php echo e($currency); ?>)</div><div class="stat-value" style="font-size:20px;"><?php echo number_format($totalBalance, 2); ?></div></div><div class="stat-icon warn"><i class="fa-solid fa-scale-balanced"></i></div></div></div>
    </div>

    <div class="card">
        <div class="card-header"><div class="fw-bold"><?php echo e($coopName); ?></div><div class="small text-muted">Payment Report</div></div>
        <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle mb-0">
                <thead><tr><th>#</th><th>Date</th><th>Farmer</th><th>Milk (L)</th><th>Payable</th><th>Paid</th><th>Balance</th><th>Method</th><th>Reference</th><th>Status</th></tr></thead>
                <tbody>
                    <?php if (empty($rows)): ?>
                        <tr><td colspan="10" class="text-center text-muted py-4">No payments found for the selected filters.</td></tr>
                    <?php else: foreach ($rows as $i => $r): ?>
                        <tr>
                            <td><?php echo $i+1; ?></td>
                            <td><?php echo format_date($r['payment_date']); ?></td>
                            <td><?php echo e($r['farmer_code'] . ' - ' . $r['farmer_name']); ?></td>
                            <td><?php echo number_format((float)$r['total_milk_litres'], 2); ?></td>
                            <td><?php echo number_format((float)$r['amount_payable'], 2); ?></td>
                            <td><?php echo number_format((float)$r['amount_paid'], 2); ?></td>
                            <td><?php echo number_format((float)$r['outstanding_balance'], 2); ?></td>
                            <td><?php echo e($r['payment_method']); ?></td>
                            <td><?php echo e($r['transaction_reference'] ?: '-'); ?></td>
                            <td><?php echo status_badge($r['payment_status']); ?></td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
                <?php if (!empty($rows)): ?>
                <tfoot><tr class="fw-bold" style="background:#F7FAF8;"><td colspan="4" class="text-end">Totals</td><td><?php echo number_format($totalPayable, 2); ?></td><td><?php echo number_format($totalPaid, 2); ?></td><td><?php echo number_format($totalBalance, 2); ?></td><td colspan="3"></td></tr></tfoot>
                <?php endif; ?>
            </table>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
