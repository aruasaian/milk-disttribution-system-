<?php
$pageTitle = 'User Management';
$activePage = 'users';
require_once __DIR__ . '/../includes/auth.php';
require_role(['admin']);
require_once __DIR__ . '/../config/database.php';
$base = app_base_url();

$q = trim($_GET['q'] ?? '');
$role = trim($_GET['role'] ?? '');
$status = trim($_GET['status'] ?? '');

$where = [];
$params = [];
if ($q !== '') { $where[] = "(LOWER(username) LIKE LOWER(?) OR LOWER(email) LIKE LOWER(?) OR LOWER(full_name) LIKE LOWER(?))"; $like = '%' . $q . '%'; array_push($params, $like, $like, $like); }
if (in_array($role, ['admin','collector','accountant'], true)) { $where[] = "role = ?"; $params[] = $role; }
if (in_array($status, ['active','inactive'], true)) { $where[] = "status = ?"; $params[] = $status; }

$sql = "SELECT * FROM users";
if ($where) $sql .= " WHERE " . implode(' AND ', $where);
$sql .= " ORDER BY id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll();

include __DIR__ . '/../includes/header.php';
?>
<div class="content-wrapper">
    <div class="page-header">
        <div>
            <h1 class="page-title">User Management</h1>
            <p class="page-subtitle">Manage system users, roles, and access.</p>
        </div>
        <div class="page-actions">
            <a href="<?php echo e($base); ?>/users/activity.php" class="btn btn-outline-success"><i class="fa-solid fa-clock-rotate-left me-2"></i>Activity Log</a>
            <a href="<?php echo e($base); ?>/users/add.php" class="btn btn-success"><i class="fa-solid fa-user-plus me-2"></i>Add User</a>
        </div>
    </div>

    <div class="filter-bar">
        <form method="get" class="row g-3 align-items-end">
            <div class="col-md-5">
                <label class="form-label">Search</label>
                <input type="text" name="q" class="form-control" placeholder="Name, username, email..." value="<?php echo e($q); ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label">Role</label>
                <select name="role" class="form-select">
                    <option value="">All roles</option>
                    <option value="admin" <?php echo $role==='admin'?'selected':''; ?>>Administrator</option>
                    <option value="collector" <?php echo $role==='collector'?'selected':''; ?>>Milk Collector</option>
                    <option value="accountant" <?php echo $role==='accountant'?'selected':''; ?>>Accountant</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">Status</label>
                <select name="status" class="form-select">
                    <option value="">All</option>
                    <option value="active" <?php echo $status==='active'?'selected':''; ?>>Active</option>
                    <option value="inactive" <?php echo $status==='inactive'?'selected':''; ?>>Inactive</option>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-success flex-fill">Filter</button>
                <a href="<?php echo e($base); ?>/users/index.php" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <div><i class="fa-solid fa-user-shield me-2 text-success"></i>System Users</div>
            <span class="text-muted small"><?php echo count($users); ?> user(s)</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Name</th>
                        <th>Username</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th>Last Login</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($users)): ?>
                    <tr><td colspan="8" class="text-center text-muted py-4">No users found.</td></tr>
                <?php else: foreach ($users as $i => $u): ?>
                    <tr>
                        <td><?php echo $i + 1; ?></td>
                        <td>
                            <div class="d-flex align-items-center">
                                <span class="avatar-initial"><?php echo e(strtoupper(substr($u['full_name'], 0, 1))); ?></span>
                                <div>
                                    <div class="fw-semibold"><?php echo e($u['full_name']); ?></div>
                                    <div class="small text-muted"><?php echo e($u['phone'] ?: ''); ?></div>
                                </div>
                            </div>
                        </td>
                        <td><?php echo e($u['username']); ?></td>
                        <td><?php echo e($u['email']); ?></td>
                        <td><span class="badge" style="background:var(--primary-pale);color:var(--primary);"><?php echo e(role_label($u['role'])); ?></span></td>
                        <td><?php echo status_badge($u['status']); ?></td>
                        <td><?php echo $u['last_login'] ? format_datetime($u['last_login']) : '<span class="text-muted">Never</span>'; ?></td>
                        <td class="text-end">
                            <div class="btn-group btn-group-sm">
                                <a class="btn btn-outline-success" href="<?php echo e($base); ?>/users/edit.php?id=<?php echo (int)$u['id']; ?>" title="Edit"><i class="fa-solid fa-pen"></i></a>
                                <?php if ((int)$u['id'] !== (int)current_user()['id']): ?>
                                <a class="btn btn-outline-danger" href="<?php echo e($base); ?>/users/delete.php?id=<?php echo (int)$u['id']; ?>" data-confirm="Deactivate this user?" title="Deactivate"><i class="fa-solid fa-user-slash"></i></a>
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


