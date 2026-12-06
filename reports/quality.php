<?php
$pageTitle = 'Milk Quality Report';
$activePage = 'reports';
require_once __DIR__ . '/../includes/auth.php';
require_login();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/_helpers.php';
$base = app_base_url();

$date_from = trim($_GET['date_from'] ?? date('Y-m-01'));
$date_to = trim($_GET['date_to'] ?? date('Y-m-d'));
$status = trim($_GET['status'] ?? '');

$where = [];
$params = [];
if ($date_from !== '') { $where[] = "q.inspection_date >= ?"; $params[] = $date_from; }
if ($date_to !== '') { $where[] = "q.inspection_date <= ?"; $params[] = $date_to; }
if (in_array($status, ['accepted', 'rejected', 'pending'], true)) { $where[] = "q.status = ?"; $params[] = $status; }

$sql = "SELECT q.*, f.full_name AS farmer_name, f.farmer_code, mc.collection_date, mc.quantity_litres, u.full_name AS inspected_by_name
        FROM milk_quality q
        JOIN farmers f ON f.id = q.farmer_id
        JOIN milk_collections mc ON mc.id = q.collection_id
        LEFT JOIN users u ON u.id = q.inspected_by";
if ($where) $sql .= " WHERE " . implode(' AND ', $where);
$sql .= " ORDER BY q.inspection_date DESC, q.id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$accepted = 0; $rejected = 0; $pending = 0; $rejectedQty = 0; $acceptedQty = 0;
foreach ($rows as $r) {
    if ($r['status'] === 'accepted') { $accepted++; $acceptedQty += (float)$r['quantity_litres']; }
    if ($r['status'] === 'rejected') { $rejected++; $rejectedQty += (float)$r['quantity_litres']; }
    if ($r['status'] === 'pending') { $pending++; }
}

$exportHeaders = ['Inspection Date','Farmer Code','Farmer Name','Collection Date','Quantity (L)','Status','Rejection Reason','Remarks','Inspected By'];
$exportRows = [];
foreach ($rows as $r) {
    $exportRows[] = [$r['inspection_date'], $r['farmer_code'], $r['farmer_name'], $r['collection_date'], $r['quantity_litres'], $r['status'], $r['rejection_reason'], $r['remarks'], $r['inspected_by_name']];
}
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    csv_output('milk_quality_report_' . $date_from . '_to_' . $date_to . '.csv', $exportHeaders, $exportRows);
}
if (isset($_GET['export']) && $_GET['export'] === 'gsheets') {
    google_sheets_export($pdo, 'Milk Quality Report (' . $date_from . ' to ' . $date_to . ')', $exportHeaders, $exportRows);
    redirect($base . '/reports/quality.php?date_from=' . urlencode($date_from) . '&date_to=' . urlencode($date_to) . '&status=' . urlencode($status));
}

include __DIR__ . '/../includes/header.php';
?>
<div class="content-wrapper">
    <div class="page-header">
        <div>
            <h1 class="page-title">Milk Quality Report</h1>
            <p class="page-subtitle">Period: <?php echo format_date($date_from); ?> to <?php echo format_date($date_to); ?></p>
        </div>
        <div class="page-actions no-print">
            <a href="<?php echo e($base); ?>/reports/index.php" class="btn btn-outline-secondary"><i class="fa-solid fa-arrow-left me-2"></i>Back</a>
            <a href="<?php echo e($base); ?>/reports/quality.php?date_from=<?php echo urlencode($date_from); ?>&date_to=<?php echo urlencode($date_to); ?>&status=<?php echo urlencode($status); ?>&export=csv" class="btn btn-outline-success"><i class="fa-solid fa-file-csv me-2"></i>Export CSV</a>
            <a href="<?php echo e($base); ?>/reports/quality.php?date_from=<?php echo urlencode($date_from); ?>&date_to=<?php echo urlencode($date_to); ?>&status=<?php echo urlencode($status); ?>&export=gsheets" class="btn btn-outline-secondary"><i class="fa-solid fa-table me-2"></i>Send to Google Sheets</a>
            <button class="btn btn-success" onclick="window.print()"><i class="fa-solid fa-print me-2"></i>Print / Save PDF</button>
        </div>
    </div>

    <div class="filter-bar no-print">
        <form method="get" class="row g-3 align-items-end">
            <div class="col-md-3"><label class="form-label">From</label><input type="date" name="date_from" class="form-control" value="<?php echo e($date_from); ?>"></div>
            <div class="col-md-3"><label class="form-label">To</label><input type="date" name="date_to" class="form-control" value="<?php echo e($date_to); ?>"></div>
            <div class="col-md-3"><label class="form-label">Status</label><select name="status" class="form-select"><option value="">All</option><option value="accepted" <?php echo $status==='accepted'?'selected':''; ?>>Accepted</option><option value="pending" <?php echo $status==='pending'?'selected':''; ?>>Pending</option><option value="rejected" <?php echo $status==='rejected'?'selected':''; ?>>Rejected</option></select></div>
            <div class="col-md-2"><button type="submit" class="btn btn-success w-100">Generate</button></div>
        </form>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-3"><div class="stat-card"><div><div class="stat-label">Accepted</div><div class="stat-value" style="font-size:24px;"><?php echo $accepted; ?></div><div class="stat-meta"><?php echo number_format($acceptedQty, 2); ?> L</div></div><div class="stat-icon green"><i class="fa-solid fa-circle-check"></i></div></div></div>
        <div class="col-md-3"><div class="stat-card"><div><div class="stat-label">Pending</div><div class="stat-value" style="font-size:24px;"><?php echo $pending; ?></div></div><div class="stat-icon warn"><i class="fa-solid fa-hourglass-half"></i></div></div></div>
        <div class="col-md-3"><div class="stat-card"><div><div class="stat-label">Rejected</div><div class="stat-value" style="font-size:24px;"><?php echo $rejected; ?></div><div class="stat-meta"><?php echo number_format($rejectedQty, 2); ?> L</div></div><div class="stat-icon danger"><i class="fa-solid fa-circle-xmark"></i></div></div></div>
        <div class="col-md-3"><div class="stat-card"><div><div class="stat-label">Total Records</div><div class="stat-value" style="font-size:24px;"><?php echo count($rows); ?></div></div><div class="stat-icon dark"><i class="fa-solid fa-vial"></i></div></div></div>
    </div>

    <div class="card">
        <div class="card-header"><div class="fw-bold"><?php echo e($coopName); ?></div><div class="small text-muted">Milk Quality Report</div></div>
        <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle mb-0">
                <thead><tr><th>#</th><th>Inspection Date</th><th>Farmer</th><th>Collection Date</th><th>Qty (L)</th><th>Status</th><th>Rejection Reason</th><th>Inspected By</th></tr></thead>
                <tbody>
                    <?php if (empty($rows)): ?>
                        <tr><td colspan="8" class="text-center text-muted py-4">No quality records found for the selected filters.</td></tr>
                    <?php else: foreach ($rows as $i => $r): ?>
                        <tr>
                            <td><?php echo $i+1; ?></td>
                            <td><?php echo format_date($r['inspection_date']); ?></td>
                            <td><?php echo e($r['farmer_code'] . ' - ' . $r['farmer_name']); ?></td>
                            <td><?php echo format_date($r['collection_date']); ?></td>
                            <td><?php echo number_format((float)$r['quantity_litres'], 2); ?></td>
                            <td><?php echo status_badge($r['status']); ?></td>
                            <td><?php echo e($r['rejection_reason'] ?: ($r['remarks'] ?: '-')); ?></td>
                            <td><?php echo e($r['inspected_by_name'] ?: '-'); ?></td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
