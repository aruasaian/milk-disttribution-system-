<?php
$pageTitle = 'Milk Quality';
$activePage = 'quality';
require_once __DIR__ . '/../includes/auth.php';
require_login();
require_once __DIR__ . '/../config/database.php';
$base = app_base_url();

$role = current_user()['role'] ?? '';
$canManage = in_array($role, ['admin', 'collector'], true);

$q = trim($_GET['q'] ?? '');
$status = trim($_GET['status'] ?? '');
$date_from = trim($_GET['date_from'] ?? '');
$date_to = trim($_GET['date_to'] ?? '');

$where = [];
$params = [];
if ($q !== '') {
    $where[] = "(LOWER(f.full_name) LIKE LOWER(?) OR LOWER(f.farmer_code) LIKE LOWER(?))";
    $like = '%' . $q . '%';
    $params[] = $like; $params[] = $like;
}
if (in_array($status, ['accepted', 'rejected', 'pending'], true)) { $where[] = "q.status = ?"; $params[] = $status; }
if ($date_from !== '') { $where[] = "q.inspection_date >= ?"; $params[] = $date_from; }
if ($date_to !== '') { $where[] = "q.inspection_date <= ?"; $params[] = $date_to; }

$sql = "SELECT q.*, f.full_name AS farmer_name, f.farmer_code, mc.collection_date, mc.collection_time, mc.quantity_litres, mc.total_amount,
               u.full_name AS inspected_by_name
        FROM milk_quality q
        JOIN farmers f ON f.id = q.farmer_id
        JOIN milk_collections mc ON mc.id = q.collection_id
        LEFT JOIN users u ON u.id = q.inspected_by";
if ($where) $sql .= " WHERE " . implode(' AND ', $where);
$sql .= " ORDER BY q.inspection_date DESC, q.id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$records = $stmt->fetchAll();

$accepted = 0; $rejected = 0; $pending = 0;
foreach ($records as $r) {
    if ($r['status'] === 'accepted') $accepted++;
    elseif ($r['status'] === 'rejected') $rejected++;
    elseif ($r['status'] === 'pending') $pending++;
}

include __DIR__ . '/../includes/header.php';
?>
<div class="content-wrapper">
    <div class="page-header">
        <div>
            <h1 class="page-title">Milk Quality</h1>
            <p class="page-subtitle">Inspect and manage milk quality records. Rejected milk is excluded from payable amounts.</p>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-4"><div class="stat-card"><div><div class="stat-label">Accepted</div><div class="stat-value" style="font-size:24px;"><?php echo $accepted; ?></div></div><div class="stat-icon green"><i class="fa-solid fa-circle-check"></i></div></div></div>
        <div class="col-md-4"><div class="stat-card"><div><div class="stat-label">Pending Inspection</div><div class="stat-value" style="font-size:24px;"><?php echo $pending; ?></div></div><div class="stat-icon warn"><i class="fa-solid fa-hourglass-half"></i></div></div></div>
        <div class="col-md-4"><div class="stat-card"><div><div class="stat-label">Rejected</div><div class="stat-value" style="font-size:24px;"><?php echo $rejected; ?></div></div><div class="stat-icon danger"><i class="fa-solid fa-circle-xmark"></i></div></div></div>
    </div>

    <div class="filter-bar">
        <form method="get" class="row g-3 align-items-end">
            <div class="col-md-4">
                <label class="form-label">Search Farmer</label>
                <input type="text" name="q" class="form-control" placeholder="Name or code..." value="<?php echo e($q); ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label">Status</label>
                <select name="status" class="form-select">
                    <option value="">All</option>
                    <option value="accepted" <?php echo $status === 'accepted' ? 'selected' : ''; ?>>Accepted</option>
                    <option value="pending" <?php echo $status === 'pending' ? 'selected' : ''; ?>>Pending</option>
                    <option value="rejected" <?php echo $status === 'rejected' ? 'selected' : ''; ?>>Rejected</option>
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
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-success flex-fill">Filter</button>
                <a href="<?php echo e($base); ?>/quality/index.php" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <div><i class="fa-solid fa-vial-circle-check me-2 text-success"></i>Quality Records</div>
            <span class="text-muted small"><?php echo count($records); ?> record(s)</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Inspection Date</th>
                        <th>Farmer</th>
                        <th>Collection</th>
                        <th>Qty (L)</th>
                        <th>Status</th>
                        <th>Remarks / Reason</th>
                        <th>Inspected By</th>
                        <?php if ($canManage): ?><th class="text-end">Action</th><?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($records)): ?>
                        <tr><td colspan="<?php echo $canManage ? 9 : 8; ?>"><div class="empty-state"><i class="fa-solid fa-vial-circle-check"></i><h6>No quality records found</h6><p class="mb-0">Quality records are created automatically when milk collections are recorded.</p></div></td></tr>
                    <?php else: foreach ($records as $i => $r): ?>
                        <tr>
                            <td><?php echo $i + 1; ?></td>
                            <td><?php echo format_date($r['inspection_date']); ?></td>
                            <td>
                                <div class="fw-semibold"><?php echo e($r['farmer_name']); ?></div>
                                <div class="small text-muted"><?php echo e($r['farmer_code']); ?></div>
                            </td>
                            <td>
                                <div><?php echo format_date($r['collection_date']); ?></div>
                                <div class="small text-muted"><?php echo e(date('h:i A', strtotime($r['collection_time']))); ?></div>
                            </td>
                            <td><?php echo number_format((float)$r['quantity_litres'], 2); ?></td>
                            <td><?php echo status_badge($r['status']); ?></td>
                            <td>
                                <?php if ($r['status'] === 'rejected' && $r['rejection_reason']): ?>
                                    <span class="text-danger"><?php echo e($r['rejection_reason']); ?></span>
                                <?php else: ?>
                                    <?php echo e($r['remarks'] ?: '-'); ?>
                                <?php endif; ?>
                            </td>
                            <td><?php echo e($r['inspected_by_name'] ?: '-'); ?></td>
                            <?php if ($canManage): ?>
                            <td class="text-end">
                                <a class="btn btn-sm btn-outline-success" href="<?php echo e($base); ?>/quality/edit.php?id=<?php echo (int)$r['id']; ?>"><i class="fa-solid fa-pen"></i></a>
                            </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>


