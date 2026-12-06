<?php
$pageTitle = 'Farmer Profile';
$activePage = 'farmers';
require_once __DIR__ . '/../includes/auth.php';
require_login();
require_once __DIR__ . '/../config/database.php';
$base = app_base_url();

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) { set_flash('danger', 'Invalid farmer.'); redirect($base . '/farmers/index.php'); }

$stmt = $pdo->prepare('SELECT f.*, u.full_name AS created_by_name FROM farmers f LEFT JOIN users u ON u.id = f.created_by WHERE f.id = ? LIMIT 1');
$stmt->execute([$id]);
$farmer = $stmt->fetch();
if (!$farmer) { set_flash('danger', 'Farmer not found.'); redirect($base . '/farmers/index.php'); }

$canManage = (current_user()['role'] === 'admin');

// Stats
$stmt = $pdo->prepare("SELECT COALESCE(SUM(quantity_litres),0) AS total_litres, COALESCE(SUM(total_amount),0) AS total_amount, COUNT(*) AS total_deliveries FROM milk_collections WHERE farmer_id = ?");
$stmt->execute([$id]);
$totals = $stmt->fetch();
$stmt = $pdo->prepare("SELECT COALESCE(SUM(quantity_litres),0) FROM milk_collections WHERE farmer_id = ? AND quality_status = 'accepted'");
$stmt->execute([$id]);
$acceptedLitres = (float)$stmt->fetchColumn();
$stmt = $pdo->prepare("SELECT COALESCE(SUM(total_amount),0) FROM milk_collections WHERE farmer_id = ? AND quality_status = 'accepted'");
$stmt->execute([$id]);
$payableAmount = (float)$stmt->fetchColumn();
$stmt = $pdo->prepare("SELECT COALESCE(SUM(amount_paid),0) FROM payments WHERE farmer_id = ?");
$stmt->execute([$id]);
$totalPaid = (float)$stmt->fetchColumn();
$outstanding = max(0, $payableAmount - $totalPaid);

$collections = $pdo->prepare("SELECT mc.*, u.full_name AS recorded_by_name FROM milk_collections mc LEFT JOIN users u ON u.id = mc.recorded_by WHERE mc.farmer_id = ? ORDER BY mc.collection_date DESC, mc.collection_time DESC LIMIT 20");
$collections->execute([$id]);
$collections = $collections->fetchAll();

$payments = $pdo->prepare("SELECT p.*, u.full_name AS recorded_by_name FROM payments p LEFT JOIN users u ON u.id = p.recorded_by WHERE p.farmer_id = ? ORDER BY p.payment_date DESC, p.id DESC LIMIT 10");
$payments->execute([$id]);
$payments = $payments->fetchAll();

include __DIR__ . '/../includes/header.php';
?>
<div class="content-wrapper">
    <div class="page-header">
        <div>
            <h1 class="page-title">Farmer Profile</h1>
            <p class="page-subtitle">View farmer details, collection history, and payment summary.</p>
        </div>
        <div class="page-actions">
            <a href="<?php echo e($base); ?>/farmers/index.php" class="btn btn-outline-secondary"><i class="fa-solid fa-arrow-left me-2"></i>Back</a>
            <?php if ($canManage): ?>
            <a href="<?php echo e($base); ?>/farmers/edit.php?id=<?php echo $id; ?>" class="btn btn-success"><i class="fa-solid fa-pen me-2"></i>Edit Farmer</a>
            <?php endif; ?>
        </div>
    </div>

    <div class="card mb-4">
        <div class="profile-header">
            <div class="profile-avatar"><?php echo e(strtoupper(substr($farmer['full_name'], 0, 1))); ?></div>
            <div class="flex-grow-1">
                <h2 class="profile-name"><?php echo e($farmer['full_name']); ?></h2>
                <div class="profile-meta">
                    <span class="me-3"><i class="fa-solid fa-id-badge me-1 text-success"></i><?php echo e($farmer['farmer_code']); ?></span>
                    <span class="me-3"><i class="fa-solid fa-location-dot me-1 text-success"></i><?php echo e($farmer['village'] ?: ($farmer['location'] ?: 'No location')); ?></span>
                    <?php echo status_badge($farmer['status']); ?>
                </div>
            </div>
        </div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-3 col-sm-6"><div class="detail-block"><div class="detail-label">National ID</div><div class="detail-value"><?php echo e($farmer['national_id'] ?: '-'); ?></div></div></div>
                <div class="col-md-3 col-sm-6"><div class="detail-block"><div class="detail-label">Phone Number</div><div class="detail-value"><?php echo e($farmer['phone'] ?: '-'); ?></div></div></div>
                <div class="col-md-3 col-sm-6"><div class="detail-block"><div class="detail-label">Gender</div><div class="detail-value"><?php echo e($farmer['gender'] ?: '-'); ?></div></div></div>
                <div class="col-md-3 col-sm-6"><div class="detail-block"><div class="detail-label">Date Registered</div><div class="detail-value"><?php echo format_date($farmer['date_registered']); ?></div></div></div>
                <div class="col-md-3 col-sm-6"><div class="detail-block"><div class="detail-label">Physical Location</div><div class="detail-value"><?php echo e($farmer['location'] ?: '-'); ?></div></div></div>
                <div class="col-md-3 col-sm-6"><div class="detail-block"><div class="detail-label">Village</div><div class="detail-value"><?php echo e($farmer['village'] ?: '-'); ?></div></div></div>
                <div class="col-md-3 col-sm-6"><div class="detail-block"><div class="detail-label">Registered By</div><div class="detail-value"><?php echo e($farmer['created_by_name'] ?: '-'); ?></div></div></div>
                <div class="col-md-3 col-sm-6"><div class="detail-block"><div class="detail-label">Created At</div><div class="detail-value"><?php echo format_datetime($farmer['created_at']); ?></div></div></div>
            </div>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-md-3 col-sm-6">
            <div class="stat-card"><div><div class="stat-label">Total Deliveries</div><div class="stat-value"><?php echo number_format((int)$totals['total_deliveries']); ?></div></div><div class="stat-icon green"><i class="fa-solid fa-list"></i></div></div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="stat-card"><div><div class="stat-label">Accepted Milk (L)</div><div class="stat-value"><?php echo number_format($acceptedLitres, 2); ?></div></div><div class="stat-icon soft"><i class="fa-solid fa-bottle-droplet"></i></div></div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="stat-card"><div><div class="stat-label">Total Paid (<?php echo e($currency); ?>)</div><div class="stat-value" style="font-size:22px;"><?php echo number_format($totalPaid, 2); ?></div></div><div class="stat-icon dark"><i class="fa-solid fa-money-bill"></i></div></div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="stat-card"><div><div class="stat-label">Outstanding (<?php echo e($currency); ?>)</div><div class="stat-value" style="font-size:22px;"><?php echo number_format($outstanding, 2); ?></div></div><div class="stat-icon warn"><i class="fa-solid fa-scale-balanced"></i></div></div>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <div><i class="fa-solid fa-bottle-droplet me-2 text-success"></i>Recent Milk Collections</div>
            <a href="<?php echo e($base); ?>/collections/index.php?farmer_id=<?php echo $id; ?>" class="btn btn-sm btn-outline-success">View All</a>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead><tr><th>Date</th><th>Time</th><th>Qty (L)</th><th>Price/L</th><th>Total (<?php echo e($currency); ?>)</th><th>Quality</th><th>Recorded By</th></tr></thead>
                <tbody>
                    <?php if (empty($collections)): ?>
                        <tr><td colspan="7" class="text-center text-muted py-4">No collections found for this farmer.</td></tr>
                    <?php else: foreach ($collections as $c): ?>
                        <tr>
                            <td><?php echo format_date($c['collection_date']); ?></td>
                            <td><?php echo e(date('h:i A', strtotime($c['collection_time']))); ?></td>
                            <td><?php echo number_format((float)$c['quantity_litres'], 2); ?></td>
                            <td><?php echo number_format((float)$c['price_per_litre'], 2); ?></td>
                            <td class="fw-semibold"><?php echo number_format((float)$c['total_amount'], 2); ?></td>
                            <td><?php echo status_badge($c['quality_status']); ?></td>
                            <td><?php echo e($c['recorded_by_name'] ?: '-'); ?></td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <div><i class="fa-solid fa-money-bill-wave me-2 text-success"></i>Payment History</div>
            <a href="<?php echo e($base); ?>/payments/index.php?farmer_id=<?php echo $id; ?>" class="btn btn-sm btn-outline-success">View All</a>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead><tr><th>Date</th><th>Payable</th><th>Paid</th><th>Balance</th><th>Method</th><th>Status</th></tr></thead>
                <tbody>
                    <?php if (empty($payments)): ?>
                        <tr><td colspan="6" class="text-center text-muted py-4">No payments recorded for this farmer.</td></tr>
                    <?php else: foreach ($payments as $p): ?>
                        <tr>
                            <td><?php echo format_date($p['payment_date']); ?></td>
                            <td><?php echo number_format((float)$p['amount_payable'], 2); ?></td>
                            <td><?php echo number_format((float)$p['amount_paid'], 2); ?></td>
                            <td><?php echo number_format((float)$p['outstanding_balance'], 2); ?></td>
                            <td><?php echo e($p['payment_method']); ?></td>
                            <td><?php echo status_badge($p['payment_status']); ?></td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
