<?php
$pageTitle = 'Milk Collections';
$activePage = 'collections';
require_once __DIR__ . '/../includes/auth.php';
require_login();
require_once __DIR__ . '/../config/database.php';
$base = app_base_url();

$role = current_user()['role'] ?? '';
$canManage = in_array($role, ['admin', 'collector'], true);
$canDelete = ($role === 'admin');

$q = trim($_GET['q'] ?? '');
$farmer_id = (int)($_GET['farmer_id'] ?? 0);
$quality = trim($_GET['quality_status'] ?? '');
$date_from = trim($_GET['date_from'] ?? '');
$date_to = trim($_GET['date_to'] ?? '');

$where = [];
$params = [];
if ($q !== '') {
    $where[] = "(LOWER(f.full_name) LIKE LOWER(?) OR LOWER(f.farmer_code) LIKE LOWER(?))";
    $like = '%' . $q . '%';
    $params[] = $like; $params[] = $like;
}
if ($farmer_id > 0) { $where[] = "mc.farmer_id = ?"; $params[] = $farmer_id; }
if (in_array($quality, ['accepted','rejected','pending'], true)) { $where[] = "mc.quality_status = ?"; $params[] = $quality; }
if ($date_from !== '') { $where[] = "mc.collection_date >= ?"; $params[] = $date_from; }
if ($date_to !== '') { $where[] = "mc.collection_date <= ?"; $params[] = $date_to; }

$sql = "SELECT mc.*, f.full_name AS farmer_name, f.farmer_code, u.full_name AS recorded_by_name
        FROM milk_collections mc
        JOIN farmers f ON f.id = mc.farmer_id
        LEFT JOIN users u ON u.id = mc.recorded_by";
if ($where) $sql .= " WHERE " . implode(' AND ', $where);
$sql .= " ORDER BY mc.collection_date DESC, mc.collection_time DESC, mc.id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$collections = $stmt->fetchAll();

$farmers = $pdo->query("SELECT id, farmer_code, full_name FROM farmers WHERE status='active' ORDER BY full_name ASC")->fetchAll();

$totalQty = 0.0; $totalAmt = 0.0;
foreach ($collections as $c) { $totalQty += (float)$c['quantity_litres']; $totalAmt += (float)$c['total_amount']; }

include __DIR__ . '/../includes/header.php';
?>
<div class="content-wrapper">
    <div class="page-header">
        <div>
            <h1 class="page-title">Milk Collections</h1>
            <p class="page-subtitle">Record and manage daily milk deliveries from farmers.</p>
        </div>
        <div class="page-actions">
            <?php if ($canManage): ?>
            <a href="<?php echo e($base); ?>/collections/add.php" class="btn btn-success"><i class="fa-solid fa-plus me-2"></i>Record Collection</a>
            <?php endif; ?>
        </div>
    </div>

    <div class="filter-bar">
        <form method="get" class="row g-3 align-items-end">
            <div class="col-md-3">
                <label class="form-label">Search Farmer</label>
                <input type="text" name="q" class="form-control" placeholder="Name or code..." value="<?php echo e($q); ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label">Farmer</label>
                <select name="farmer_id" class="form-select">
                    <option value="">All farmers</option>
                    <?php foreach ($farmers as $f): ?>
                        <option value="<?php echo (int)$f['id']; ?>" <?php echo $farmer_id === (int)$f['id'] ? 'selected' : ''; ?>><?php echo e($f['farmer_code'] . ' - ' . $f['full_name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">Quality Status</label>
                <select name="quality_status" class="form-select">
                    <option value="">All</option>
                    <option value="accepted" <?php echo $quality==='accepted'?'selected':''; ?>>Accepted</option>
                    <option value="rejected" <?php echo $quality==='rejected'?'selected':''; ?>>Rejected</option>
                    <option value="pending" <?php echo $quality==='pending'?'selected':''; ?>>Pending</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">From</label>
                <input type="date" name="date_from" class="form-control" value="<?php echo e($date_from); ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label">To</label>
                <input type="date" name="date_to" class="form-control" value="<?php echo e($date_to); ?>">
            </div>
            <div class="col-12 d-flex gap-2">
                <button type="submit" class="btn btn-success"><i class="fa-solid fa-filter me-2"></i>Apply Filters</button>
                <a href="<?php echo e($base); ?>/collections/index.php" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="stat-card"><div><div class="stat-label">Records</div><div class="stat-value" style="font-size:24px;"><?php echo count($collections); ?></div></div><div class="stat-icon green"><i class="fa-solid fa-list"></i></div></div>
        </div>
        <div class="col-md-4">
            <div class="stat-card"><div><div class="stat-label">Total Quantity (L)</div><div class="stat-value" style="font-size:24px;"><?php echo number_format($totalQty, 2); ?></div></div><div class="stat-icon soft"><i class="fa-solid fa-bottle-droplet"></i></div></div>
        </div>
        <div class="col-md-4">
            <div class="stat-card"><div><div class="stat-label">Total Amount (<?php echo e($currency); ?>)</div><div class="stat-value" style="font-size:24px;"><?php echo number_format($totalAmt, 2); ?></div></div><div class="stat-icon dark"><i class="fa-solid fa-coins"></i></div></div>
        </div>
    </div>

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <div><i class="fa-solid fa-bottle-droplet me-2 text-success"></i>Collection Records</div>
            <span class="text-muted small"><?php echo count($collections); ?> record(s)</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Date</th>
                        <th>Farmer</th>
                        <th>Qty (L)</th>
                        <th>Price/L</th>
                        <th>Total (<?php echo e($currency); ?>)</th>
                        <th>Quality</th>
                        <th>Recorded By</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($collections)): ?>
                    <tr><td colspan="9"><div class="empty-state"><i class="fa-solid fa-bottle-droplet"></i><h6>No collections found</h6><p class="mb-0">No milk collection records match your filters.</p></div></td></tr>
                <?php else: foreach ($collections as $i => $c): ?>
                    <tr>
                        <td><?php echo $i + 1; ?></td>
                        <td>
                            <div class="fw-semibold"><?php echo format_date($c['collection_date']); ?></div>
                            <div class="small text-muted"><?php echo e(date('h:i A', strtotime($c['collection_time']))); ?></div>
                        </td>
                        <td>
                            <div class="fw-semibold"><?php echo e($c['farmer_name']); ?></div>
                            <div class="small text-muted"><?php echo e($c['farmer_code']); ?></div>
                        </td>
                        <td><?php echo number_format((float)$c['quantity_litres'], 2); ?></td>
                        <td><?php echo number_format((float)$c['price_per_litre'], 2); ?></td>
                        <td class="fw-semibold"><?php echo number_format((float)$c['total_amount'], 2); ?></td>
                        <td><?php echo status_badge($c['quality_status']); ?></td>
                        <td><?php echo e($c['recorded_by_name'] ?: '-'); ?></td>
                        <td class="text-end">
                            <div class="btn-group btn-group-sm">
                                <?php if ($canManage): ?>
                                <a class="btn btn-outline-success" href="<?php echo e($base); ?>/collections/edit.php?id=<?php echo (int)$c['id']; ?>" title="Edit"><i class="fa-solid fa-pen"></i></a>
                                <?php endif; ?>
                                <?php if ($canDelete): ?>
                                <a class="btn btn-outline-danger" href="<?php echo e($base); ?>/collections/delete.php?id=<?php echo (int)$c['id']; ?>" data-confirm="Are you sure you want to delete this collection record?" title="Delete"><i class="fa-solid fa-trash"></i></a>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>


