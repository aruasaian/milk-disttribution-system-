<?php
$pageTitle = 'Farmers';
$activePage = 'farmers';
require_once __DIR__ . '/../includes/auth.php';
require_login();
require_once __DIR__ . '/../config/database.php';
$base = app_base_url();

$role = current_user()['role'] ?? '';
$canManage = ($role === 'admin');

$q = trim($_GET['q'] ?? '');
$status = trim($_GET['status'] ?? '');

$where = [];
$params = [];
if ($q !== '') {
    $where[] = "(LOWER(farmer_code) LIKE LOWER(?) OR LOWER(full_name) LIKE LOWER(?) OR LOWER(phone) LIKE LOWER(?) OR LOWER(national_id) LIKE LOWER(?) OR LOWER(village) LIKE LOWER(?))";
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like, $like, $like);
}
if ($status !== '' && in_array($status, ['active', 'inactive'], true)) {
    $where[] = "status = ?";
    $params[] = $status;
}
$sql = "SELECT * FROM farmers";
if ($where) $sql .= " WHERE " . implode(' AND ', $where);
$sql .= " ORDER BY id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$farmers = $stmt->fetchAll();

include __DIR__ . '/../includes/header.php';
?>
<div class="content-wrapper">
    <div class="page-header">
        <div>
            <h1 class="page-title">Farmers</h1>
            <p class="page-subtitle">Manage registered farmers and their profiles.</p>
        </div>
        <div class="page-actions">
            <?php if ($canManage): ?>
            <a href="<?php echo e($base); ?>/farmers/add.php" class="btn btn-success"><i class="fa-solid fa-user-plus me-2"></i>Register Farmer</a>
            <?php endif; ?>
        </div>
    </div>

    <div class="filter-bar">
        <form method="get" class="row g-3 align-items-end">
            <div class="col-md-6">
                <label class="form-label">Search</label>
                <input type="text" name="q" class="form-control" placeholder="Search by name, code, phone, ID, village..." value="<?php echo e($q); ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label">Status</label>
                <select name="status" class="form-select">
                    <option value="">All statuses</option>
                    <option value="active" <?php echo $status === 'active' ? 'selected' : ''; ?>>Active</option>
                    <option value="inactive" <?php echo $status === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-success flex-fill"><i class="fa-solid fa-magnifying-glass me-2"></i>Filter</button>
                <a href="<?php echo e($base); ?>/farmers/index.php" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <div><i class="fa-solid fa-users me-2 text-success"></i>Farmer List</div>
            <span class="text-muted small"><?php echo count($farmers); ?> record(s)</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Farmer Code</th>
                        <th>Full Name</th>
                        <th>Phone</th>
                        <th>Village</th>
                        <th>Registered</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($farmers)): ?>
                    <tr>
                        <td colspan="8">
                            <div class="empty-state">
                                <i class="fa-solid fa-users"></i>
                                <h6>No farmers found</h6>
                                <p class="mb-0">No farmer records match your search, or no farmers have been registered yet.</p>
                            </div>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($farmers as $i => $f): ?>
                    <tr>
                        <td><?php echo $i + 1; ?></td>
                        <td><span class="fw-semibold text-primary-green"><?php echo e($f['farmer_code']); ?></span></td>
                        <td>
                            <div class="d-flex align-items-center">
                                <span class="avatar-initial"><?php echo e(strtoupper(substr($f['full_name'], 0, 1))); ?></span>
                                <div>
                                    <div class="fw-semibold"><?php echo e($f['full_name']); ?></div>
                                    <div class="small text-muted"><?php echo e($f['national_id'] ?: 'No National ID'); ?></div>
                                </div>
                            </div>
                        </td>
                        <td><?php echo e($f['phone'] ?: '-'); ?></td>
                        <td><?php echo e($f['village'] ?: '-'); ?></td>
                        <td><?php echo format_date($f['date_registered']); ?></td>
                        <td><?php echo status_badge($f['status']); ?></td>
                        <td class="text-end">
                            <div class="btn-group btn-group-sm">
                                <a class="btn btn-outline-secondary" href="<?php echo e($base); ?>/farmers/view.php?id=<?php echo (int)$f['id']; ?>" title="View"><i class="fa-solid fa-eye"></i></a>
                                <?php if ($canManage): ?>
                                <a class="btn btn-outline-success" href="<?php echo e($base); ?>/farmers/edit.php?id=<?php echo (int)$f['id']; ?>" title="Edit"><i class="fa-solid fa-pen"></i></a>
                                <a class="btn btn-outline-danger" href="<?php echo e($base); ?>/farmers/delete.php?id=<?php echo (int)$f['id']; ?>" data-confirm="Are you sure you want to deactivate/delete this farmer? This may be blocked if the farmer has linked records." title="Delete/Deactivate"><i class="fa-solid fa-trash"></i></a>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>


