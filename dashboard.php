<?php
$pageTitle = 'Dashboard';
$activePage = 'dashboard';
require_once __DIR__ . '/includes/auth.php';
require_login();
require_once __DIR__ . '/config/database.php';
$base = app_base_url();

$today = date('Y-m-d');
$monthStart = date('Y-m-01');
$monthEnd = date('Y-m-t');

// Stats
$totalFarmers = (int)$pdo->query("SELECT COUNT(*) FROM farmers WHERE status = 'active'")->fetchColumn();
$totalMilkToday = (float)$pdo->query("SELECT COALESCE(SUM(quantity_litres),0) FROM milk_collections WHERE collection_date = " . sql_today() . " AND quality_status = 'accepted'")->fetchColumn();
$totalMilkMonth = (float)$pdo->query("SELECT COALESCE(SUM(quantity_litres),0) FROM milk_collections WHERE collection_date BETWEEN '$monthStart' AND '$monthEnd' AND quality_status = 'accepted'")->fetchColumn();
$totalPaymentsMade = (float)$pdo->query("SELECT COALESCE(SUM(amount_paid),0) FROM payments")->fetchColumn();
$totalPayable = (float)$pdo->query("SELECT COALESCE(SUM(total_amount),0) FROM milk_collections WHERE quality_status = 'accepted'")->fetchColumn();
$outstandingPayments = max(0, $totalPayable - $totalPaymentsMade);
$activeUsers = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE status = 'active'")->fetchColumn();
$todayCollectionsCount = (int)$pdo->query("SELECT COUNT(*) FROM milk_collections WHERE collection_date = " . sql_today())->fetchColumn();

// Recent collections
$recentCollections = $pdo->query("
    SELECT mc.id, mc.collection_date, mc.collection_time, mc.quantity_litres, mc.total_amount, mc.quality_status,
           f.full_name AS farmer_name, f.farmer_code
    FROM milk_collections mc
    JOIN farmers f ON f.id = mc.farmer_id
    ORDER BY mc.collection_date DESC, mc.collection_time DESC, mc.id DESC
    LIMIT 8
")->fetchAll();

// Recent farmers
$recentFarmers = $pdo->query("
    SELECT id, farmer_code, full_name, phone, village, date_registered, status
    FROM farmers
    ORDER BY id DESC
    LIMIT 5
")->fetchAll();

// Monthly chart (last 6 months)
$monthlyLabels = [];
$monthlyData = [];
for ($i = 5; $i >= 0; $i--) {
    $start = date('Y-m-01', strtotime("-$i months"));
    $end = date('Y-m-t', strtotime("-$i months"));
    $label = date('M Y', strtotime($start));
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(quantity_litres),0) FROM milk_collections WHERE collection_date BETWEEN ? AND ? AND quality_status = 'accepted'");
    $stmt->execute([$start, $end]);
    $monthlyLabels[] = $label;
    $monthlyData[] = (float)$stmt->fetchColumn();
}

// Weekly chart (last 7 days)
$weeklyLabels = [];
$weeklyData = [];
for ($i = 6; $i >= 0; $i--) {
    $day = date('Y-m-d', strtotime("-$i days"));
    $label = date('D', strtotime($day));
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(quantity_litres),0) FROM milk_collections WHERE collection_date = ? AND quality_status = 'accepted'");
    $stmt->execute([$day]);
    $weeklyLabels[] = $label;
    $weeklyData[] = (float)$stmt->fetchColumn();
}

// Payment stats for donut
$paidCount = (int)$pdo->query("SELECT COUNT(*) FROM payments WHERE payment_status = 'paid'")->fetchColumn();
$partialCount = (int)$pdo->query("SELECT COUNT(*) FROM payments WHERE payment_status = 'partial'")->fetchColumn();
$pendingCount = (int)$pdo->query("SELECT COUNT(*) FROM payments WHERE payment_status = 'pending'")->fetchColumn();

include __DIR__ . '/includes/header.php';
?>
<div class="content-wrapper">
    <div class="page-header">
        <div>
            <h1 class="page-title">Dashboard</h1>
            <p class="page-subtitle">Overview of milk collection, farmers, and payment performance.</p>
        </div>
        <div class="page-actions">
            <a href="<?php echo e($base); ?>/collections/add.php" class="btn btn-success"><i class="fa-solid fa-plus me-2"></i>Record Collection</a>
            <a href="<?php echo e($base); ?>/farmers/add.php" class="btn btn-outline-success"><i class="fa-solid fa-user-plus me-2"></i>Add Farmer</a>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-12 col-sm-6 col-xl-4">
            <div class="stat-card">
                <div>
                    <div class="stat-label">Total Registered Farmers</div>
                    <div class="stat-value"><?php echo number_format($totalFarmers); ?></div>
                    <div class="stat-meta"><span class="text-success">Active</span> farmers in the system</div>
                </div>
                <div class="stat-icon green"><i class="fa-solid fa-users"></i></div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-4">
            <div class="stat-card">
                <div>
                    <div class="stat-label">Milk Collected Today</div>
                    <div class="stat-value"><?php echo number_format($totalMilkToday, 2); ?> <span style="font-size:14px;font-weight:600;color:#6B7A70;">L</span></div>
                    <div class="stat-meta"><?php echo number_format($todayCollectionsCount); ?> collection(s) recorded today</div>
                </div>
                <div class="stat-icon soft"><i class="fa-solid fa-bottle-droplet"></i></div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-4">
            <div class="stat-card">
                <div>
                    <div class="stat-label">Milk Collected This Month</div>
                    <div class="stat-value"><?php echo number_format($totalMilkMonth, 2); ?> <span style="font-size:14px;font-weight:600;color:#6B7A70;">L</span></div>
                    <div class="stat-meta"><?php echo date('F Y'); ?></div>
                </div>
                <div class="stat-icon green"><i class="fa-solid fa-calendar-check"></i></div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-4">
            <div class="stat-card">
                <div>
                    <div class="stat-label">Total Payments Made</div>
                    <div class="stat-value"><?php echo e($currency); ?> <?php echo number_format($totalPaymentsMade, 2); ?></div>
                    <div class="stat-meta">Cumulative amount paid to farmers</div>
                </div>
                <div class="stat-icon dark"><i class="fa-solid fa-money-bill-wave"></i></div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-4">
            <div class="stat-card">
                <div>
                    <div class="stat-label">Outstanding Farmer Payments</div>
                    <div class="stat-value"><?php echo e($currency); ?> <?php echo number_format($outstandingPayments, 2); ?></div>
                    <div class="stat-meta"><span class="text-danger" style="font-weight:600;">Balance</span> pending payment</div>
                </div>
                <div class="stat-icon warn"><i class="fa-solid fa-file-invoice-dollar"></i></div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-4">
            <div class="stat-card">
                <div>
                    <div class="stat-label">Active Users</div>
                    <div class="stat-value"><?php echo number_format($activeUsers); ?></div>
                    <div class="stat-meta">System users with active access</div>
                </div>
                <div class="stat-icon soft"><i class="fa-solid fa-user-shield"></i></div>
            </div>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-12 col-xl-8">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <div><i class="fa-solid fa-chart-line me-2 text-success"></i>Monthly Milk Collection</div>
                    <span class="badge" style="background:var(--primary-pale);color:var(--primary);">Last 6 Months (Litres)</span>
                </div>
                <div class="card-body">
                    <div class="chart-wrap">
                        <canvas id="monthlyChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-12 col-xl-4">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <div><i class="fa-solid fa-chart-pie me-2 text-success"></i>Payment Status</div>
                </div>
                <div class="card-body">
                    <div class="chart-wrap" style="min-height:260px;">
                        <canvas id="paymentChart"></canvas>
                    </div>
                    <div class="mt-3 small">
                        <div class="d-flex justify-content-between py-1 border-bottom"><span><span class="badge bg-success me-2">&nbsp;</span>Paid</span><strong><?php echo $paidCount; ?></strong></div>
                        <div class="d-flex justify-content-between py-1 border-bottom"><span><span class="badge bg-warning me-2">&nbsp;</span>Partial</span><strong><?php echo $partialCount; ?></strong></div>
                        <div class="d-flex justify-content-between py-1"><span><span class="badge bg-secondary me-2">&nbsp;</span>Pending</span><strong><?php echo $pendingCount; ?></strong></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-12 col-xl-5">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <div><i class="fa-solid fa-chart-column me-2 text-success"></i>Weekly Collection</div>
                    <span class="text-muted small">Last 7 days</span>
                </div>
                <div class="card-body">
                    <div class="chart-wrap">
                        <canvas id="weeklyChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-12 col-xl-7">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <div><i class="fa-solid fa-clock-rotate-left me-2 text-success"></i>Recent Milk Collections</div>
                    <a href="<?php echo e($base); ?>/collections/index.php" class="btn btn-sm btn-outline-success">View All</a>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Farmer</th>
                                <th>Qty (L)</th>
                                <th>Amount (<?php echo e($currency); ?>)</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if (empty($recentCollections)): ?>
                            <tr><td colspan="5" class="text-center text-muted py-4">No milk collections recorded yet.</td></tr>
                        <?php else: ?>
                            <?php foreach ($recentCollections as $row): ?>
                                <tr>
                                    <td>
                                        <div class="fw-semibold"><?php echo format_date($row['collection_date']); ?></div>
                                        <div class="small text-muted"><?php echo e(date('h:i A', strtotime($row['collection_time']))); ?></div>
                                    </td>
                                    <td>
                                        <div class="fw-semibold"><?php echo e($row['farmer_name']); ?></div>
                                        <div class="small text-muted"><?php echo e($row['farmer_code']); ?></div>
                                    </td>
                                    <td><?php echo number_format((float)$row['quantity_litres'], 2); ?></td>
                                    <td><?php echo number_format((float)$row['total_amount'], 2); ?></td>
                                    <td><?php echo status_badge($row['quality_status']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-12 col-xl-7">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <div><i class="fa-solid fa-user-plus me-2 text-success"></i>Recently Registered Farmers</div>
                    <a href="<?php echo e($base); ?>/farmers/index.php" class="btn btn-sm btn-outline-success">View All</a>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Farmer</th>
                                <th>Village</th>
                                <th>Phone</th>
                                <th>Registered</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if (empty($recentFarmers)): ?>
                            <tr><td colspan="5" class="text-center text-muted py-4">No farmers registered yet.</td></tr>
                        <?php else: ?>
                            <?php foreach ($recentFarmers as $f): ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <span class="avatar-initial"><?php echo e(strtoupper(substr($f['full_name'], 0, 1))); ?></span>
                                            <div>
                                                <div class="fw-semibold"><?php echo e($f['full_name']); ?></div>
                                                <div class="small text-muted"><?php echo e($f['farmer_code']); ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td><?php echo e($f['village'] ?: '-'); ?></td>
                                    <td><?php echo e($f['phone'] ?: '-'); ?></td>
                                    <td><?php echo format_date($f['date_registered']); ?></td>
                                    <td><?php echo status_badge($f['status']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-12 col-xl-5">
            <div class="card h-100">
                <div class="card-header"><i class="fa-solid fa-bolt me-2 text-success"></i>Quick Actions</div>
                <div class="card-body">
                    <div class="d-grid gap-3">
                        <a class="quick-action" href="<?php echo e($base); ?>/collections/add.php">
                            <div class="quick-action-icon"><i class="fa-solid fa-plus"></i></div>
                            <div>
                                <div class="quick-action-title">Record Milk Collection</div>
                                <div class="quick-action-desc">Capture a new farmer milk delivery</div>
                            </div>
                        </a>
                        <a class="quick-action" href="<?php echo e($base); ?>/farmers/add.php">
                            <div class="quick-action-icon"><i class="fa-solid fa-user-plus"></i></div>
                            <div>
                                <div class="quick-action-title">Register New Farmer</div>
                                <div class="quick-action-desc">Add a new farmer to the cooperative</div>
                            </div>
                        </a>
                        <a class="quick-action" href="<?php echo e($base); ?>/payments/add.php">
                            <div class="quick-action-icon"><i class="fa-solid fa-hand-holding-dollar"></i></div>
                            <div>
                                <div class="quick-action-title">Record Payment</div>
                                <div class="quick-action-desc">Pay a farmer and update balances</div>
                            </div>
                        </a>
                        <a class="quick-action" href="<?php echo e($base); ?>/reports/index.php">
                            <div class="quick-action-icon"><i class="fa-solid fa-file-lines"></i></div>
                            <div>
                                <div class="quick-action-title">View Reports</div>
                                <div class="quick-action-desc">Generate collection and payment reports</div>
                            </div>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const monthlyCtx = document.getElementById('monthlyChart');
    if (monthlyCtx) {
        new Chart(monthlyCtx, {
            type: 'line',
            data: {
                labels: <?php echo json_encode($monthlyLabels); ?>,
                datasets: [{
                    label: 'Milk (Litres)',
                    data: <?php echo json_encode($monthlyData); ?>,
                    borderColor: '#176B3A',
                    backgroundColor: 'rgba(23,107,58,0.10)',
                    fill: true,
                    tension: 0.35,
                    pointBackgroundColor: '#176B3A',
                    pointRadius: 4,
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: { beginAtZero: true, ticks: { color: '#6B7A70' }, grid: { color: '#EDF1EE' } },
                    x: { ticks: { color: '#6B7A70' }, grid: { display: false } }
                }
            }
        });
    }

    const weeklyCtx = document.getElementById('weeklyChart');
    if (weeklyCtx) {
        new Chart(weeklyCtx, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode($weeklyLabels); ?>,
                datasets: [{
                    label: 'Litres',
                    data: <?php echo json_encode($weeklyData); ?>,
                    backgroundColor: '#2C8C52',
                    borderRadius: 6,
                    maxBarThickness: 42
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: { beginAtZero: true, ticks: { color: '#6B7A70' }, grid: { color: '#EDF1EE' } },
                    x: { ticks: { color: '#6B7A70' }, grid: { display: false } }
                }
            }
        });
    }

    const paymentCtx = document.getElementById('paymentChart');
    if (paymentCtx) {
        new Chart(paymentCtx, {
            type: 'doughnut',
            data: {
                labels: ['Paid', 'Partial', 'Pending'],
                datasets: [{
                    data: [<?php echo $paidCount; ?>, <?php echo $partialCount; ?>, <?php echo $pendingCount; ?>],
                    backgroundColor: ['#2C8C52', '#F3B21B', '#9AA7A1'],
                    borderWidth: 0,
                    hoverOffset: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '68%',
                plugins: { legend: { display: false } }
            }
        });
    }
});
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>


