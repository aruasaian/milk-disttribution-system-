<?php
$pageTitle = 'Monthly Milk Collection Report';
$activePage = 'reports';
require_once __DIR__ . '/../includes/auth.php';
require_login();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/_helpers.php';
$base = app_base_url();

$month = trim($_GET['month'] ?? date('Y-m'));
if (!preg_match('/^\d{4}-\d{2}$/', $month)) $month = date('Y-m');
$start = $month . '-01';
$end = date('Y-m-t', strtotime($start));

$stmt = $pdo->prepare("SELECT mc.*, f.full_name AS farmer_name, f.farmer_code
    FROM milk_collections mc
    JOIN farmers f ON f.id = mc.farmer_id
    WHERE mc.collection_date BETWEEN ? AND ?
    ORDER BY mc.collection_date ASC, mc.collection_time ASC");
$stmt->execute([$start, $end]);
$rows = $stmt->fetchAll();

$byFarmerStmt = $pdo->prepare("SELECT f.farmer_code, f.full_name,
    COUNT(mc.id) AS deliveries,
    SUM(mc.quantity_litres) AS total_qty,
    SUM(CASE WHEN mc.quality_status='accepted' THEN mc.quantity_litres ELSE 0 END) AS accepted_qty,
    SUM(CASE WHEN mc.quality_status='accepted' THEN mc.total_amount ELSE 0 END) AS accepted_amount
    FROM milk_collections mc
    JOIN farmers f ON f.id = mc.farmer_id
    WHERE mc.collection_date BETWEEN ? AND ?
    GROUP BY f.id, f.farmer_code, f.full_name
    ORDER BY accepted_qty DESC, f.full_name ASC");
$byFarmerStmt->execute([$start, $end]);
$byFarmer = $byFarmerStmt->fetchAll();

$totalQty = 0; $totalAmount = 0; $acceptedQty = 0; $acceptedAmount = 0;
foreach ($rows as $r) {
    $totalQty += (float)$r['quantity_litres'];
    $totalAmount += (float)$r['total_amount'];
    if ($r['quality_status'] === 'accepted') { $acceptedQty += (float)$r['quantity_litres']; $acceptedAmount += (float)$r['total_amount']; }
}

$exportHeaders = ['Farmer Code','Farmer Name','Deliveries','Total Qty (L)','Accepted Qty (L)','Accepted Amount'];
$exportRows = [];
foreach ($byFarmer as $r) {
    $exportRows[] = [$r['farmer_code'], $r['full_name'], $r['deliveries'], number_format((float)$r['total_qty'],2,'.',''), number_format((float)$r['accepted_qty'],2,'.',''), number_format((float)$r['accepted_amount'],2,'.','')];
}
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    csv_output('monthly_milk_collection_' . $month . '.csv', $exportHeaders, $exportRows);
}
if (isset($_GET['export']) && $_GET['export'] === 'gsheets') {
    google_sheets_export($pdo, 'Monthly Milk Collection Report (' . date('F Y', strtotime($start)) . ')', $exportHeaders, $exportRows);
    redirect($base . '/reports/monthly.php?month=' . urlencode($month));
}

include __DIR__ . '/../includes/header.php';
?>
<div class="content-wrapper">
    <div class="page-header">
        <div>
            <h1 class="page-title">Monthly Milk Collection Report</h1>
            <p class="page-subtitle">Period: <?php echo e(date('F Y', strtotime($start))); ?></p>
        </div>
        <div class="page-actions no-print">
            <a href="<?php echo e($base); ?>/reports/index.php" class="btn btn-outline-secondary"><i class="fa-solid fa-arrow-left me-2"></i>Back</a>
            <a href="<?php echo e($base); ?>/reports/monthly.php?month=<?php echo urlencode($month); ?>&export=csv" class="btn btn-outline-success"><i class="fa-solid fa-file-csv me-2"></i>Export CSV</a>
            <a href="<?php echo e($base); ?>/reports/monthly.php?month=<?php echo urlencode($month); ?>&export=gsheets" class="btn btn-outline-secondary"><i class="fa-solid fa-table me-2"></i>Send to Google Sheets</a>
            <button class="btn btn-success" onclick="window.print()"><i class="fa-solid fa-print me-2"></i>Print / Save PDF</button>
        </div>
    </div>

    <div class="filter-bar no-print">
        <form method="get" class="row g-3 align-items-end">
            <div class="col-md-3">
                <label class="form-label">Select Month</label>
                <input type="month" name="month" class="form-control" value="<?php echo e($month); ?>">
            </div>
            <div class="col-md-2"><button type="submit" class="btn btn-success w-100">Generate</button></div>
        </form>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-3"><div class="stat-card"><div><div class="stat-label">Total Deliveries</div><div class="stat-value" style="font-size:24px;"><?php echo count($rows); ?></div></div><div class="stat-icon green"><i class="fa-solid fa-list"></i></div></div></div>
        <div class="col-md-3"><div class="stat-card"><div><div class="stat-label">Total Quantity (L)</div><div class="stat-value" style="font-size:24px;"><?php echo number_format($totalQty, 2); ?></div></div><div class="stat-icon soft"><i class="fa-solid fa-bottle-droplet"></i></div></div></div>
        <div class="col-md-3"><div class="stat-card"><div><div class="stat-label">Accepted Qty (L)</div><div class="stat-value" style="font-size:24px;"><?php echo number_format($acceptedQty, 2); ?></div></div><div class="stat-icon green"><i class="fa-solid fa-circle-check"></i></div></div></div>
        <div class="col-md-3"><div class="stat-card"><div><div class="stat-label">Accepted Amount (<?php echo e($currency); ?>)</div><div class="stat-value" style="font-size:22px;"><?php echo number_format($acceptedAmount, 2); ?></div></div><div class="stat-icon dark"><i class="fa-solid fa-coins"></i></div></div></div>
    </div>

    <div class="card mb-4">
        <div class="card-header"><div class="fw-bold"><?php echo e($coopName); ?></div><div class="small text-muted">Monthly Farmer Summary &mdash; <?php echo e(date('F Y', strtotime($start))); ?></div></div>
        <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle mb-0">
                <thead><tr><th>#</th><th>Farmer Code</th><th>Farmer Name</th><th>Deliveries</th><th>Total Qty (L)</th><th>Accepted Qty (L)</th><th>Accepted Amount (<?php echo e($currency); ?>)</th></tr></thead>
                <tbody>
                    <?php if (empty($byFarmer)): ?>
                        <tr><td colspan="7" class="text-center text-muted py-4">No collections found for this month.</td></tr>
                    <?php else: foreach ($byFarmer as $i => $r): ?>
                        <tr>
                            <td><?php echo $i + 1; ?></td>
                            <td><?php echo e($r['farmer_code']); ?></td>
                            <td><?php echo e($r['full_name']); ?></td>
                            <td><?php echo (int)$r['deliveries']; ?></td>
                            <td><?php echo number_format((float)$r['total_qty'], 2); ?></td>
                            <td><?php echo number_format((float)$r['accepted_qty'], 2); ?></td>
                            <td><?php echo number_format((float)$r['accepted_amount'], 2); ?></td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
                <?php if (!empty($byFarmer)): ?>
                <tfoot><tr class="fw-bold" style="background:#F7FAF8;"><td colspan="4" class="text-end">Totals</td><td><?php echo number_format($totalQty, 2); ?></td><td><?php echo number_format($acceptedQty, 2); ?></td><td><?php echo number_format($acceptedAmount, 2); ?></td></tr></tfoot>
                <?php endif; ?>
            </table>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
