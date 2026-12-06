<?php
$pageTitle = 'Farmer Collection Report';
$activePage = 'reports';
require_once __DIR__ . '/../includes/auth.php';
require_login();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/_helpers.php';
$base = app_base_url();

$farmers = $pdo->query("SELECT id, farmer_code, full_name FROM farmers ORDER BY full_name ASC")->fetchAll();
$farmer_id = (int)($_GET['farmer_id'] ?? 0);
$date_from = trim($_GET['date_from'] ?? date('Y-m-01'));
$date_to = trim($_GET['date_to'] ?? date('Y-m-d'));

$farmer = null;
$rows = [];
$summary = ['deliveries'=>0,'total_qty'=>0,'accepted_qty'=>0,'accepted_amount'=>0,'rejected_qty'=>0,'pending_qty'=>0];
if ($farmer_id > 0) {
    $stmt = $pdo->prepare("SELECT * FROM farmers WHERE id = ? LIMIT 1");
    $stmt->execute([$farmer_id]);
    $farmer = $stmt->fetch();
    if ($farmer) {
        $q = "SELECT mc.*, u.full_name AS recorded_by_name FROM milk_collections mc LEFT JOIN users u ON u.id = mc.recorded_by WHERE mc.farmer_id = ?";
        $params = [$farmer_id];
        if ($date_from !== '') { $q .= " AND mc.collection_date >= ?"; $params[] = $date_from; }
        if ($date_to !== '') { $q .= " AND mc.collection_date <= ?"; $params[] = $date_to; }
        $q .= " ORDER BY mc.collection_date DESC, mc.collection_time DESC";
        $stmt = $pdo->prepare($q);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();
        foreach ($rows as $r) {
            $summary['deliveries']++;
            $summary['total_qty'] += (float)$r['quantity_litres'];
            if ($r['quality_status'] === 'accepted') { $summary['accepted_qty'] += (float)$r['quantity_litres']; $summary['accepted_amount'] += (float)$r['total_amount']; }
            if ($r['quality_status'] === 'rejected') { $summary['rejected_qty'] += (float)$r['quantity_litres']; }
            if ($r['quality_status'] === 'pending') { $summary['pending_qty'] += (float)$r['quantity_litres']; }
        }
    }
}

$exportHeaders = ['Date','Time','Quantity (L)','Price/L','Total Amount','Quality Status','Recorded By'];
$exportRows = [];
foreach ($rows as $r) {
    $exportRows[] = [$r['collection_date'], $r['collection_time'], $r['quantity_litres'], $r['price_per_litre'], $r['total_amount'], $r['quality_status'], $r['recorded_by_name']];
}
if (isset($_GET['export']) && $_GET['export'] === 'csv' && $farmer) {
    csv_output('farmer_collection_' . $farmer['farmer_code'] . '.csv', $exportHeaders, $exportRows);
}
if (isset($_GET['export']) && $_GET['export'] === 'gsheets' && $farmer) {
    google_sheets_export($pdo, 'Farmer Collection Report (' . $farmer['farmer_code'] . ' - ' . $farmer['full_name'] . ')', $exportHeaders, $exportRows);
    redirect($base . '/reports/farmer.php?farmer_id=' . $farmer_id . '&date_from=' . urlencode($date_from) . '&date_to=' . urlencode($date_to));
}

include __DIR__ . '/../includes/header.php';
?>
<div class="content-wrapper">
    <div class="page-header">
        <div>
            <h1 class="page-title">Farmer Collection Report</h1>
            <p class="page-subtitle">View delivery history and totals for an individual farmer.</p>
        </div>
        <div class="page-actions no-print">
            <a href="<?php echo e($base); ?>/reports/index.php" class="btn btn-outline-secondary"><i class="fa-solid fa-arrow-left me-2"></i>Back</a>
            <?php if ($farmer): ?>
            <a href="<?php echo e($base); ?>/reports/farmer.php?farmer_id=<?php echo $farmer_id; ?>&date_from=<?php echo urlencode($date_from); ?>&date_to=<?php echo urlencode($date_to); ?>&export=csv" class="btn btn-outline-success"><i class="fa-solid fa-file-csv me-2"></i>Export CSV</a>
            <a href="<?php echo e($base); ?>/reports/farmer.php?farmer_id=<?php echo $farmer_id; ?>&date_from=<?php echo urlencode($date_from); ?>&date_to=<?php echo urlencode($date_to); ?>&export=gsheets" class="btn btn-outline-secondary"><i class="fa-solid fa-table me-2"></i>Send to Google Sheets</a>
            <button class="btn btn-success" onclick="window.print()"><i class="fa-solid fa-print me-2"></i>Print / Save PDF</button>
            <?php endif; ?>
        </div>
    </div>

    <div class="filter-bar no-print">
        <form method="get" class="row g-3 align-items-end">
            <div class="col-md-4">
                <label class="form-label">Farmer</label>
                <select name="farmer_id" class="form-select" required>
                    <option value="">-- Select farmer --</option>
                    <?php foreach ($farmers as $f): ?>
                        <option value="<?php echo (int)$f['id']; ?>" <?php echo $farmer_id === (int)$f['id'] ? 'selected' : ''; ?>><?php echo e($f['farmer_code'] . ' - ' . $f['full_name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3"><label class="form-label">From</label><input type="date" name="date_from" class="form-control" value="<?php echo e($date_from); ?>"></div>
            <div class="col-md-3"><label class="form-label">To</label><input type="date" name="date_to" class="form-control" value="<?php echo e($date_to); ?>"></div>
            <div class="col-md-2"><button type="submit" class="btn btn-success w-100">Generate</button></div>
        </form>
    </div>

    <?php if (!$farmer): ?>
        <div class="card"><div class="card-body"><div class="empty-state"><i class="fa-solid fa-user"></i><h6>Select a farmer</h6><p class="mb-0">Choose a farmer and date range to generate the report.</p></div></div></div>
    <?php else: ?>
        <div class="card mb-4">
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <div class="fw-bold fs-5"><?php echo e($farmer['full_name']); ?></div>
                        <div class="text-muted"><?php echo e($farmer['farmer_code']); ?> <?php if ($farmer['village']): ?> &middot; <?php echo e($farmer['village']); ?><?php endif; ?></div>
                    </div>
                    <div class="col-md-6 text-md-end mt-2 mt-md-0">
                        <div class="text-muted small">Report Period</div>
                        <div class="fw-semibold"><?php echo format_date($date_from); ?> to <?php echo format_date($date_to); ?></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-md-3"><div class="stat-card"><div><div class="stat-label">Deliveries</div><div class="stat-value" style="font-size:24px;"><?php echo $summary['deliveries']; ?></div></div><div class="stat-icon green"><i class="fa-solid fa-list"></i></div></div></div>
            <div class="col-md-3"><div class="stat-card"><div><div class="stat-label">Accepted Qty (L)</div><div class="stat-value" style="font-size:24px;"><?php echo number_format($summary['accepted_qty'], 2); ?></div></div><div class="stat-icon soft"><i class="fa-solid fa-bottle-droplet"></i></div></div></div>
            <div class="col-md-3"><div class="stat-card"><div><div class="stat-label">Accepted Amount (<?php echo e($currency); ?>)</div><div class="stat-value" style="font-size:22px;"><?php echo number_format($summary['accepted_amount'], 2); ?></div></div><div class="stat-icon dark"><i class="fa-solid fa-coins"></i></div></div></div>
            <div class="col-md-3"><div class="stat-card"><div><div class="stat-label">Rejected / Pending (L)</div><div class="stat-value" style="font-size:22px;"><?php echo number_format($summary['rejected_qty'], 2); ?> / <?php echo number_format($summary['pending_qty'], 2); ?></div></div><div class="stat-icon warn"><i class="fa-solid fa-triangle-exclamation"></i></div></div></div>
        </div>

        <div class="card">
            <div class="card-header"><div class="fw-bold"><?php echo e($coopName); ?></div><div class="small text-muted">Farmer Collection Report &mdash; <?php echo e($farmer['farmer_code']); ?></div></div>
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle mb-0">
                    <thead><tr><th>#</th><th>Date</th><th>Time</th><th>Qty (L)</th><th>Price/L</th><th>Total (<?php echo e($currency); ?>)</th><th>Quality</th><th>Recorded By</th></tr></thead>
                    <tbody>
                        <?php if (empty($rows)): ?>
                            <tr><td colspan="8" class="text-center text-muted py-4">No collections found for the selected period.</td></tr>
                        <?php else: foreach ($rows as $i => $r): ?>
                            <tr>
                                <td><?php echo $i+1; ?></td>
                                <td><?php echo format_date($r['collection_date']); ?></td>
                                <td><?php echo e(date('h:i A', strtotime($r['collection_time']))); ?></td>
                                <td><?php echo number_format((float)$r['quantity_litres'], 2); ?></td>
                                <td><?php echo number_format((float)$r['price_per_litre'], 2); ?></td>
                                <td><?php echo number_format((float)$r['total_amount'], 2); ?></td>
                                <td><?php echo status_badge($r['quality_status']); ?></td>
                                <td><?php echo e($r['recorded_by_name'] ?: '-'); ?></td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                    <?php if (!empty($rows)): ?>
                    <tfoot><tr class="fw-bold" style="background:#F7FAF8;"><td colspan="3" class="text-end">Total (all)</td><td><?php echo number_format($summary['total_qty'], 2); ?></td><td></td><td><?php echo number_format($summary['accepted_amount'], 2); ?> (accepted)</td><td colspan="2"></td></tr></tfoot>
                    <?php endif; ?>
                </table>
            </div>
        </div>
    <?php endif; ?>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
