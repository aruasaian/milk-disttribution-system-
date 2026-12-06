<?php
$pageTitle = 'Weekly Milk Collection Report';
$activePage = 'reports';
require_once __DIR__ . '/../includes/auth.php';
require_login();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/_helpers.php';
$base = app_base_url();

$defaultTo = date('Y-m-d');
$defaultFrom = date('Y-m-d', strtotime('-6 days'));
$date_from = trim($_GET['date_from'] ?? $defaultFrom);
$date_to = trim($_GET['date_to'] ?? $defaultTo);
if ($date_from === '') $date_from = $defaultFrom;
if ($date_to === '') $date_to = $defaultTo;

$stmt = $pdo->prepare("SELECT mc.*, f.full_name AS farmer_name, f.farmer_code
    FROM milk_collections mc
    JOIN farmers f ON f.id = mc.farmer_id
    WHERE mc.collection_date BETWEEN ? AND ?
    ORDER BY mc.collection_date ASC, mc.collection_time ASC");
$stmt->execute([$date_from, $date_to]);
$rows = $stmt->fetchAll();

// Daily summary
$summaryStmt = $pdo->prepare("SELECT collection_date,
    COUNT(*) AS deliveries,
    SUM(quantity_litres) AS total_qty,
    SUM(total_amount) AS total_amount,
    SUM(CASE WHEN quality_status='accepted' THEN quantity_litres ELSE 0 END) AS accepted_qty,
    SUM(CASE WHEN quality_status='accepted' THEN total_amount ELSE 0 END) AS accepted_amount
    FROM milk_collections
    WHERE collection_date BETWEEN ? AND ?
    GROUP BY collection_date
    ORDER BY collection_date ASC");
$summaryStmt->execute([$date_from, $date_to]);
$daily = $summaryStmt->fetchAll();

$totalQty = 0; $totalAmount = 0; $acceptedQty = 0; $acceptedAmount = 0;
foreach ($rows as $r) {
    $totalQty += (float)$r['quantity_litres'];
    $totalAmount += (float)$r['total_amount'];
    if ($r['quality_status'] === 'accepted') { $acceptedQty += (float)$r['quantity_litres']; $acceptedAmount += (float)$r['total_amount']; }
}

$exportHeaders = ['Date','Time','Farmer Code','Farmer Name','Quantity (L)','Price/L','Total Amount','Quality Status'];
$exportRows = [];
foreach ($rows as $r) {
    $exportRows[] = [$r['collection_date'], $r['collection_time'], $r['farmer_code'], $r['farmer_name'], $r['quantity_litres'], $r['price_per_litre'], $r['total_amount'], $r['quality_status']];
}
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    csv_output('weekly_milk_collection_' . $date_from . '_to_' . $date_to . '.csv', $exportHeaders, $exportRows);
}
if (isset($_GET['export']) && $_GET['export'] === 'gsheets') {
    google_sheets_export($pdo, 'Weekly Milk Collection Report (' . $date_from . ' to ' . $date_to . ')', $exportHeaders, $exportRows);
    redirect($base . '/reports/weekly.php?date_from=' . urlencode($date_from) . '&date_to=' . urlencode($date_to));
}

include __DIR__ . '/../includes/header.php';
?>
<div class="content-wrapper">
    <div class="page-header">
        <div>
            <h1 class="page-title">Weekly Milk Collection Report</h1>
            <p class="page-subtitle">Period: <?php echo format_date($date_from); ?> to <?php echo format_date($date_to); ?></p>
        </div>
        <div class="page-actions no-print">
            <a href="<?php echo e($base); ?>/reports/index.php" class="btn btn-outline-secondary"><i class="fa-solid fa-arrow-left me-2"></i>Back</a>
            <a href="<?php echo e($base); ?>/reports/weekly.php?date_from=<?php echo urlencode($date_from); ?>&date_to=<?php echo urlencode($date_to); ?>&export=csv" class="btn btn-outline-success"><i class="fa-solid fa-file-csv me-2"></i>Export CSV</a>
            <a href="<?php echo e($base); ?>/reports/weekly.php?date_from=<?php echo urlencode($date_from); ?>&date_to=<?php echo urlencode($date_to); ?>&export=gsheets" class="btn btn-outline-secondary"><i class="fa-solid fa-table me-2"></i>Send to Google Sheets</a>
            <button class="btn btn-success" onclick="window.print()"><i class="fa-solid fa-print me-2"></i>Print / Save PDF</button>
        </div>
    </div>

    <div class="filter-bar no-print">
        <form method="get" class="row g-3 align-items-end">
            <div class="col-md-3"><label class="form-label">From</label><input type="date" name="date_from" class="form-control" value="<?php echo e($date_from); ?>"></div>
            <div class="col-md-3"><label class="form-label">To</label><input type="date" name="date_to" class="form-control" value="<?php echo e($date_to); ?>"></div>
            <div class="col-md-2"><button type="submit" class="btn btn-success w-100">Generate</button></div>
        </form>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-3"><div class="stat-card"><div><div class="stat-label">Deliveries</div><div class="stat-value" style="font-size:24px;"><?php echo count($rows); ?></div></div><div class="stat-icon green"><i class="fa-solid fa-list"></i></div></div></div>
        <div class="col-md-3"><div class="stat-card"><div><div class="stat-label">Total Quantity (L)</div><div class="stat-value" style="font-size:24px;"><?php echo number_format($totalQty, 2); ?></div></div><div class="stat-icon soft"><i class="fa-solid fa-bottle-droplet"></i></div></div></div>
        <div class="col-md-3"><div class="stat-card"><div><div class="stat-label">Accepted Qty (L)</div><div class="stat-value" style="font-size:24px;"><?php echo number_format($acceptedQty, 2); ?></div></div><div class="stat-icon green"><i class="fa-solid fa-circle-check"></i></div></div></div>
        <div class="col-md-3"><div class="stat-card"><div><div class="stat-label">Accepted Amount (<?php echo e($currency); ?>)</div><div class="stat-value" style="font-size:22px;"><?php echo number_format($acceptedAmount, 2); ?></div></div><div class="stat-icon dark"><i class="fa-solid fa-coins"></i></div></div></div>
    </div>

    <div class="card mb-4">
        <div class="card-header"><i class="fa-solid fa-chart-column me-2 text-success"></i>Daily Summary</div>
        <div class="table-responsive">
            <table class="table table-bordered align-middle mb-0">
                <thead><tr><th>Date</th><th>Deliveries</th><th>Total Qty (L)</th><th>Accepted Qty (L)</th><th>Accepted Amount (<?php echo e($currency); ?>)</th></tr></thead>
                <tbody>
                    <?php if (empty($daily)): ?>
                        <tr><td colspan="5" class="text-center text-muted py-3">No data for this period.</td></tr>
                    <?php else: foreach ($daily as $d): ?>
                        <tr>
                            <td><?php echo format_date($d['collection_date']); ?></td>
                            <td><?php echo (int)$d['deliveries']; ?></td>
                            <td><?php echo number_format((float)$d['total_qty'], 2); ?></td>
                            <td><?php echo number_format((float)$d['accepted_qty'], 2); ?></td>
                            <td><?php echo number_format((float)$d['accepted_amount'], 2); ?></td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><div class="fw-bold"><?php echo e($coopName); ?></div><div class="small text-muted">Weekly/Range Collection Details</div></div>
        <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle mb-0">
                <thead><tr><th>#</th><th>Date</th><th>Time</th><th>Farmer</th><th>Qty (L)</th><th>Price/L</th><th>Total</th><th>Quality</th></tr></thead>
                <tbody>
                    <?php if (empty($rows)): ?>
                        <tr><td colspan="8" class="text-center text-muted py-4">No collections found for this period.</td></tr>
                    <?php else: foreach ($rows as $i => $r): ?>
                        <tr>
                            <td><?php echo $i+1; ?></td>
                            <td><?php echo format_date($r['collection_date']); ?></td>
                            <td><?php echo e(date('h:i A', strtotime($r['collection_time']))); ?></td>
                            <td><?php echo e($r['farmer_code'] . ' - ' . $r['farmer_name']); ?></td>
                            <td><?php echo number_format((float)$r['quantity_litres'], 2); ?></td>
                            <td><?php echo number_format((float)$r['price_per_litre'], 2); ?></td>
                            <td><?php echo number_format((float)$r['total_amount'], 2); ?></td>
                            <td><?php echo status_badge($r['quality_status']); ?></td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
