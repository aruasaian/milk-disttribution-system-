<?php
$pageTitle = 'Outstanding Payments Report';
$activePage = 'reports';
require_once __DIR__ . '/../includes/auth.php';
require_login();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/_helpers.php';
$base = app_base_url();

$q = trim($_GET['q'] ?? '');

$sql = "SELECT f.id, f.farmer_code, f.full_name, f.phone, f.village,
    COALESCE(SUM(CASE WHEN mc.quality_status='accepted' THEN mc.quantity_litres ELSE 0 END),0) AS accepted_litres,
    COALESCE(SUM(CASE WHEN mc.quality_status='accepted' THEN mc.total_amount ELSE 0 END),0) AS total_payable,
    COALESCE((SELECT SUM(p.amount_paid) FROM payments p WHERE p.farmer_id = f.id),0) AS total_paid
    FROM farmers f
    LEFT JOIN milk_collections mc ON mc.farmer_id = f.id
    WHERE f.status = 'active'";
$params = [];
if ($q !== '') { $sql .= " AND (LOWER(f.full_name) LIKE LOWER(?) OR LOWER(f.farmer_code) LIKE LOWER(?))"; $like = '%' . $q . '%'; $params[] = $like; $params[] = $like; }
$sql .= " GROUP BY f.id, f.farmer_code, f.full_name, f.phone, f.village HAVING (COALESCE(SUM(CASE WHEN mc.quality_status='accepted' THEN mc.total_amount ELSE 0 END),0) - COALESCE((SELECT SUM(p.amount_paid) FROM payments p WHERE p.farmer_id = f.id),0)) > 0.009 ORDER BY (total_payable - total_paid) DESC, f.full_name ASC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$totalPayable = 0; $totalPaid = 0; $totalOutstanding = 0;
foreach ($rows as $r) { $totalPayable += (float)$r['total_payable']; $totalPaid += (float)$r['total_paid']; $totalOutstanding += max(0, (float)$r['total_payable'] - (float)$r['total_paid']); }

$exportHeaders = ['Farmer Code','Farmer Name','Phone','Village','Accepted Litres','Total Payable','Total Paid','Outstanding Balance'];
$exportRows = [];
foreach ($rows as $r) {
    $outstanding = max(0, (float)$r['total_payable'] - (float)$r['total_paid']);
    $exportRows[] = [$r['farmer_code'], $r['full_name'], $r['phone'], $r['village'], number_format((float)$r['accepted_litres'],2,'.',''), number_format((float)$r['total_payable'],2,'.',''), number_format((float)$r['total_paid'],2,'.',''), number_format($outstanding,2,'.','')];
}
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    csv_output('outstanding_payments_report.csv', $exportHeaders, $exportRows);
}
if (isset($_GET['export']) && $_GET['export'] === 'gsheets') {
    google_sheets_export($pdo, 'Outstanding Payments Report', $exportHeaders, $exportRows);
    redirect($base . '/reports/outstanding.php?q=' . urlencode($q));
}

include __DIR__ . '/../includes/header.php';
?>
<div class="content-wrapper">
    <div class="page-header">
        <div>
            <h1 class="page-title">Outstanding Payments Report</h1>
            <p class="page-subtitle">Farmers with unpaid or partially paid balances (based on accepted milk).</p>
        </div>
        <div class="page-actions no-print">
            <a href="<?php echo e($base); ?>/reports/index.php" class="btn btn-outline-secondary"><i class="fa-solid fa-arrow-left me-2"></i>Back</a>
            <a href="<?php echo e($base); ?>/reports/outstanding.php?q=<?php echo urlencode($q); ?>&export=csv" class="btn btn-outline-success"><i class="fa-solid fa-file-csv me-2"></i>Export CSV</a>
            <a href="<?php echo e($base); ?>/reports/outstanding.php?q=<?php echo urlencode($q); ?>&export=gsheets" class="btn btn-outline-secondary"><i class="fa-solid fa-table me-2"></i>Send to Google Sheets</a>
            <button class="btn btn-success" onclick="window.print()"><i class="fa-solid fa-print me-2"></i>Print / Save PDF</button>
        </div>
    </div>

    <div class="filter-bar no-print">
        <form method="get" class="row g-3 align-items-end">
            <div class="col-md-5"><label class="form-label">Search Farmer</label><input type="text" name="q" class="form-control" placeholder="Name or code..." value="<?php echo e($q); ?>"></div>
            <div class="col-md-2"><button type="submit" class="btn btn-success w-100">Filter</button></div>
            <div class="col-md-2"><a href="<?php echo e($base); ?>/reports/outstanding.php" class="btn btn-outline-secondary w-100">Reset</a></div>
        </form>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-4"><div class="stat-card"><div><div class="stat-label">Farmers Owing</div><div class="stat-value" style="font-size:24px;"><?php echo count($rows); ?></div></div><div class="stat-icon warn"><i class="fa-solid fa-users"></i></div></div></div>
        <div class="col-md-4"><div class="stat-card"><div><div class="stat-label">Total Payable (<?php echo e($currency); ?>)</div><div class="stat-value" style="font-size:22px;"><?php echo number_format($totalPayable, 2); ?></div></div><div class="stat-icon dark"><i class="fa-solid fa-file-invoice"></i></div></div></div>
        <div class="col-md-4"><div class="stat-card"><div><div class="stat-label">Total Outstanding (<?php echo e($currency); ?>)</div><div class="stat-value" style="font-size:22px;"><?php echo number_format($totalOutstanding, 2); ?></div></div><div class="stat-icon danger"><i class="fa-solid fa-circle-exclamation"></i></div></div></div>
    </div>

    <div class="card">
        <div class="card-header"><div class="fw-bold"><?php echo e($coopName); ?></div><div class="small text-muted">Outstanding Farmer Payments</div></div>
        <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle mb-0">
                <thead><tr><th>#</th><th>Farmer</th><th>Phone</th><th>Village</th><th>Accepted (L)</th><th>Payable</th><th>Paid</th><th>Outstanding</th></tr></thead>
                <tbody>
                    <?php if (empty($rows)): ?>
                        <tr><td colspan="8" class="text-center text-muted py-4">No outstanding balances found.</td></tr>
                    <?php else: foreach ($rows as $i => $r): $outstanding = max(0, (float)$r['total_payable'] - (float)$r['total_paid']); ?>
                        <tr>
                            <td><?php echo $i+1; ?></td>
                            <td><div class="fw-semibold"><?php echo e($r['full_name']); ?></div><div class="small text-muted"><?php echo e($r['farmer_code']); ?></div></td>
                            <td><?php echo e($r['phone'] ?: '-'); ?></td>
                            <td><?php echo e($r['village'] ?: '-'); ?></td>
                            <td><?php echo number_format((float)$r['accepted_litres'], 2); ?></td>
                            <td><?php echo number_format((float)$r['total_payable'], 2); ?></td>
                            <td><?php echo number_format((float)$r['total_paid'], 2); ?></td>
                            <td class="fw-bold text-danger"><?php echo number_format($outstanding, 2); ?></td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
                <?php if (!empty($rows)): ?>
                <tfoot><tr class="fw-bold" style="background:#F7FAF8;"><td colspan="5" class="text-end">Totals</td><td><?php echo number_format($totalPayable, 2); ?></td><td><?php echo number_format($totalPaid, 2); ?></td><td class="text-danger"><?php echo number_format($totalOutstanding, 2); ?></td></tr></tfoot>
                <?php endif; ?>
            </table>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>


