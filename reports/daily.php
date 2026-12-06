<?php
$pageTitle = 'Daily Milk Collection Report';
$activePage = 'reports';
require_once __DIR__ . '/../includes/auth.php';
require_login();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/_helpers.php';
$base = app_base_url();

$date = trim($_GET['date'] ?? date('Y-m-d'));
if ($date === '') $date = date('Y-m-d');

$stmt = $pdo->prepare("SELECT mc.*, f.full_name AS farmer_name, f.farmer_code, u.full_name AS recorded_by_name
    FROM milk_collections mc
    JOIN farmers f ON f.id = mc.farmer_id
    LEFT JOIN users u ON u.id = mc.recorded_by
    WHERE mc.collection_date = ?
    ORDER BY mc.collection_time ASC, mc.id ASC");
$stmt->execute([$date]);
$rows = $stmt->fetchAll();

$totalQty = 0; $totalAmount = 0; $acceptedQty = 0; $acceptedAmount = 0; $rejected = 0; $pending = 0;
foreach ($rows as $r) {
    $totalQty += (float)$r['quantity_litres'];
    $totalAmount += (float)$r['total_amount'];
    if ($r['quality_status'] === 'accepted') { $acceptedQty += (float)$r['quantity_litres']; $acceptedAmount += (float)$r['total_amount']; }
    if ($r['quality_status'] === 'rejected') $rejected++;
    if ($r['quality_status'] === 'pending') $pending++;
}

$exportHeaders = ['Date','Time','Farmer Code','Farmer Name','Quantity (L)','Price/L','Total Amount','Quality Status','Recorded By'];
$exportRows = [];
foreach ($rows as $r) {
    $exportRows[] = [$r['collection_date'], $r['collection_time'], $r['farmer_code'], $r['farmer_name'], $r['quantity_litres'], $r['price_per_litre'], $r['total_amount'], $r['quality_status'], $r['recorded_by_name']];
}
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    csv_output('daily_milk_collection_' . $date . '.csv', $exportHeaders, $exportRows);
}
if (isset($_GET['export']) && $_GET['export'] === 'gsheets') {
    google_sheets_export($pdo, 'Daily Milk Collection Report (' . $date . ')', $exportHeaders, $exportRows);
    redirect($base . '/reports/daily.php?date=' . urlencode($date));
}

include __DIR__ . '/../includes/header.php';
?>
<div class="content-wrapper">
    <div class="page-header">
        <div>
            <h1 class="page-title">Daily Milk Collection Report</h1>
            <p class="page-subtitle">Collection summary for <?php echo format_date($date); ?>.</p>
        </div>
        <div class="page-actions no-print">
            <a href="<?php echo e($base); ?>/reports/index.php" class="btn btn-outline-secondary"><i class="fa-solid fa-arrow-left me-2"></i>Back</a>
            <a href="<?php echo e($base); ?>/reports/daily.php?date=<?php echo urlencode($date); ?>&export=csv" class="btn btn-outline-success"><i class="fa-solid fa-file-csv me-2"></i>Export CSV</a>
            <a href="<?php echo e($base); ?>/reports/daily.php?date=<?php echo urlencode($date); ?>&export=gsheets" class="btn btn-outline-secondary"><i class="fa-solid fa-table me-2"></i>Send to Google Sheets</a>
            <button class="btn btn-success" onclick="window.print()"><i class="fa-solid fa-print me-2"></i>Print / Save PDF</button>
        </div>
    </div>

    <div class="filter-bar no-print">
        <form method="get" class="row g-3 align-items-end">
            <div class="col-md-4">
                <label class="form-label">Select Date</label>
                <input type="date" name="date" class="form-control" value="<?php echo e($date); ?>">
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-success w-100">Generate</button>
            </div>
        </form>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-3"><div class="stat-card"><div><div class="stat-label">Total Records</div><div class="stat-value" style="font-size:24px;"><?php echo count($rows); ?></div></div><div class="stat-icon green"><i class="fa-solid fa-list"></i></div></div></div>
        <div class="col-md-3"><div class="stat-card"><div><div class="stat-label">Total Quantity (L)</div><div class="stat-value" style="font-size:24px;"><?php echo number_format($totalQty, 2); ?></div></div><div class="stat-icon soft"><i class="fa-solid fa-bottle-droplet"></i></div></div></div>
        <div class="col-md-3"><div class="stat-card"><div><div class="stat-label">Accepted Amount (<?php echo e($currency); ?>)</div><div class="stat-value" style="font-size:22px;"><?php echo number_format($acceptedAmount, 2); ?></div></div><div class="stat-icon dark"><i class="fa-solid fa-coins"></i></div></div></div>
        <div class="col-md-3"><div class="stat-card"><div><div class="stat-label">Rejected / Pending</div><div class="stat-value" style="font-size:24px;"><?php echo $rejected; ?> / <?php echo $pending; ?></div></div><div class="stat-icon warn"><i class="fa-solid fa-triangle-exclamation"></i></div></div></div>
    </div>

    <div class="card">
        <div class="card-header">
            <div class="fw-bold"><?php echo e($coopName); ?></div>
            <div class="small text-muted">Daily Milk Collection Report &mdash; <?php echo format_date($date); ?></div>
        </div>
        <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Time</th>
                        <th>Farmer Code</th>
                        <th>Farmer Name</th>
                        <th>Qty (L)</th>
                        <th>Price/L</th>
                        <th>Total (<?php echo e($currency); ?>)</th>
                        <th>Quality</th>
                        <th>Recorded By</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($rows)): ?>
                        <tr><td colspan="9" class="text-center text-muted py-4">No collections found for this date.</td></tr>
                    <?php else: foreach ($rows as $i => $r): ?>
                        <tr>
                            <td><?php echo $i + 1; ?></td>
                            <td><?php echo e(date('h:i A', strtotime($r['collection_time']))); ?></td>
                            <td><?php echo e($r['farmer_code']); ?></td>
                            <td><?php echo e($r['farmer_name']); ?></td>
                            <td><?php echo number_format((float)$r['quantity_litres'], 2); ?></td>
                            <td><?php echo number_format((float)$r['price_per_litre'], 2); ?></td>
                            <td><?php echo number_format((float)$r['total_amount'], 2); ?></td>
                            <td><?php echo status_badge($r['quality_status']); ?></td>
                            <td><?php echo e($r['recorded_by_name'] ?: '-'); ?></td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
                <?php if (!empty($rows)): ?>
                <tfoot>
                    <tr class="fw-bold" style="background:#F7FAF8;">
                        <td colspan="4" class="text-end">Totals</td>
                        <td><?php echo number_format($totalQty, 2); ?></td>
                        <td></td>
                        <td><?php echo number_format($totalAmount, 2); ?></td>
                        <td colspan="2">Accepted: <?php echo number_format($acceptedQty, 2); ?> L / <?php echo e($currency); ?> <?php echo number_format($acceptedAmount, 2); ?></td>
                    </tr>
                </tfoot>
                <?php endif; ?>
            </table>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
