<?php
$pageTitle = 'Reports & Analytics';
$activePage = 'reports';
require_once __DIR__ . '/../includes/auth.php';
require_login();
require_once __DIR__ . '/../config/database.php';
$base = app_base_url();

$today = date('Y-m-d');
$monthStart = date('Y-m-01');

include __DIR__ . '/../includes/header.php';
?>
<div class="content-wrapper">
    <div class="page-header">
        <div>
            <h1 class="page-title">Reports & Analytics</h1>
            <p class="page-subtitle">Generate, filter, print, and export operational and financial reports.</p>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-md-6 col-xl-4">
            <div class="card h-100">
                <div class="card-body">
                    <div class="d-flex align-items-start gap-3">
                        <div class="stat-icon green"><i class="fa-solid fa-calendar-day"></i></div>
                        <div>
                            <h5 class="fw-bold mb-1">Daily Milk Collection</h5>
                            <p class="text-muted mb-3">View all milk collections for a specific day with totals and quality status.</p>
                            <a href="<?php echo e($base); ?>/reports/daily.php?date=<?php echo e($today); ?>" class="btn btn-sm btn-success">Open Report</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-6 col-xl-4">
            <div class="card h-100">
                <div class="card-body">
                    <div class="d-flex align-items-start gap-3">
                        <div class="stat-icon soft"><i class="fa-solid fa-calendar-week"></i></div>
                        <div>
                            <h5 class="fw-bold mb-1">Weekly Milk Collection</h5>
                            <p class="text-muted mb-3">Analyze milk deliveries across a selected week/date range.</p>
                            <a href="<?php echo e($base); ?>/reports/weekly.php" class="btn btn-sm btn-success">Open Report</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-6 col-xl-4">
            <div class="card h-100">
                <div class="card-body">
                    <div class="d-flex align-items-start gap-3">
                        <div class="stat-icon green"><i class="fa-solid fa-calendar-days"></i></div>
                        <div>
                            <h5 class="fw-bold mb-1">Monthly Milk Collection</h5>
                            <p class="text-muted mb-3">Monthly totals, trends, and collection breakdown by farmer.</p>
                            <a href="<?php echo e($base); ?>/reports/monthly.php?month=<?php echo date('Y-m'); ?>" class="btn btn-sm btn-success">Open Report</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-6 col-xl-4">
            <div class="card h-100">
                <div class="card-body">
                    <div class="d-flex align-items-start gap-3">
                        <div class="stat-icon dark"><i class="fa-solid fa-user"></i></div>
                        <div>
                            <h5 class="fw-bold mb-1">Farmer Collection Report</h5>
                            <p class="text-muted mb-3">View delivery history and totals for an individual farmer.</p>
                            <a href="<?php echo e($base); ?>/reports/farmer.php" class="btn btn-sm btn-success">Open Report</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-6 col-xl-4">
            <div class="card h-100">
                <div class="card-body">
                    <div class="d-flex align-items-start gap-3">
                        <div class="stat-icon warn"><i class="fa-solid fa-vial-circle-check"></i></div>
                        <div>
                            <h5 class="fw-bold mb-1">Milk Quality Report</h5>
                            <p class="text-muted mb-3">Track accepted, pending, and rejected milk with reasons.</p>
                            <a href="<?php echo e($base); ?>/reports/quality.php?date_from=<?php echo e($monthStart); ?>&date_to=<?php echo e($today); ?>" class="btn btn-sm btn-success">Open Report</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-6 col-xl-4">
            <div class="card h-100">
                <div class="card-body">
                    <div class="d-flex align-items-start gap-3">
                        <div class="stat-icon green"><i class="fa-solid fa-money-bill-wave"></i></div>
                        <div>
                            <h5 class="fw-bold mb-1">Payment Report</h5>
                            <p class="text-muted mb-3">Review payments made to farmers by date range and method.</p>
                            <a href="<?php echo e($base); ?>/reports/payments.php?date_from=<?php echo e($monthStart); ?>&date_to=<?php echo e($today); ?>" class="btn btn-sm btn-success">Open Report</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-6 col-xl-4">
            <div class="card h-100">
                <div class="card-body">
                    <div class="d-flex align-items-start gap-3">
                        <div class="stat-icon danger"><i class="fa-solid fa-file-invoice-dollar"></i></div>
                        <div>
                            <h5 class="fw-bold mb-1">Outstanding Payments</h5>
                            <p class="text-muted mb-3">See farmers with unpaid or partially paid balances.</p>
                            <a href="<?php echo e($base); ?>/reports/outstanding.php" class="btn btn-sm btn-success">Open Report</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="card mt-4">
        <div class="card-header"><i class="fa-solid fa-circle-info me-2 text-success"></i>Export Options</div>
        <div class="card-body">
            <p class="mb-2">Each report supports:</p>
            <ul class="mb-0 text-muted">
                <li>Filtering by date range / farmer / status (where applicable)</li>
                <li>Printing (use the <strong>Print</strong> button or your browser's Save as PDF)</li>
                <li>CSV export (downloadable spreadsheet-compatible file)</li>
                <li>Google Sheets export when a Google Apps Script webhook URL is configured in <a href="<?php echo e($base); ?>/settings/index.php">Settings</a></li>
            </ul>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
