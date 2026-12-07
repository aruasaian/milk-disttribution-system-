<?php
$pageTitle = 'User Activity Log';
$activePage = 'users';
require_once __DIR__ . '/../includes/auth.php';
require_role(['admin']);
require_once __DIR__ . '/../config/database.php';
$base = app_base_url();

$q = trim($_GET['q'] ?? '');
$user_id = (int)($_GET['user_id'] ?? 0);
$module = trim($_GET['module'] ?? '');
$date_from = trim($_GET['date_from'] ?? '');
$date_to = trim($_GET['date_to'] ?? '');

$where = [];
$params = [];
if ($q !== '') { $where[] = "(LOWER(al.action) LIKE LOWER(?) OR LOWER(al.details) LIKE LOWER(?) OR LOWER(u.full_name) LIKE LOWER(?) OR LOWER(u.username) LIKE LOWER(?))"; $like = '%' . $q . '%'; array_push($params, $like, $like, $like, $like); }
if ($user_id > 0) { $where[] = "al.user_id = ?"; $params[] = $user_id; }
if ($module !== '') { $where[] = "al.module = ?"; $params[] = $module; }
if ($date_from !== '') { $where[] = "DATE(al.created_at) >= ?"; $params[] = $date_from; }
if ($date_to !== '') { $where[] = "DATE(al.created_at) <= ?"; $params[] = $date_to; }

$sql = "SELECT al.*, u.full_name AS user_name, u.username, u.role
        FROM activity_logs al
        LEFT JOIN users u ON u.id = al.user_id";
if ($where) $sql .= " WHERE " . implode(' AND ', $where);
$sql .= " ORDER BY al.created_at DESC, al.id DESC LIMIT 200";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$logs = $stmt->fetchAll();

$users = $pdo->query("SELECT id, full_name, username FROM users ORDER BY full_name ASC")->fetchAll();
$modules = $pdo->query("SELECT DISTINCT module FROM activity_logs ORDER BY module ASC")->fetchAll();

include __DIR__ . '/../includes/header.php';
?>
<div class="content-wrapper">
    <div class="page-header">
        <div>
            <h1 class="page-title">User Activity Log</h1>
            <p class="page-subtitle">Track system actions performed by users.</p>
        </div>
        <div class="page-actions">
            <a href="<?php echo e($base); ?>/users/index.php" class="btn btn-outline-secondary"><i class="fa-solid fa-arrow-left me-2"></i>Back to Users</a>
        </div>
    </div>

    <div class="filter-bar">
        <form method="get" class="row g-3 align-items-end">
            <div class="col-md-3">
                <label class="form-label">Search</label>
                <input type="text" name="q" class="form-control" placeholder="Action, details, user..." value="<?php echo e($q); ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label">User</label>
                <select name="user_id" class="form-select">
                    <option value="">All users</option>
                    <?php foreach ($users as $u): ?>
                        <option value="<?php echo (int)$u['id']; ?>" <?php echo $user_id === (int)$u['id'] ? 'selected' : ''; ?>><?php echo e($u['full_name'] . ' (' . $u['username'] . ')'); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">Module</label>
                <select name="module" class="form-select">
                    <option value="">All modules</option>
                    <?php foreach ($modules as $m): ?>
                        <option value="<?php echo e($m['module']); ?>" <?php echo $module === $m['module'] ? 'selected' : ''; ?>><?php echo e($m['module']); ?></option>
                    <?php endforeach; ?>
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
                <button type="submit" class="btn btn-success"><i class="fa-solid fa-filter me-2"></i>Filter</button>
                <a href="<?php echo e($base); ?>/users/activity.php" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <div><i class="fa-solid fa-clock-rotate-left me-2 text-success"></i>Activity Records</div>
            <span class="text-muted small">Showing latest <?php echo count($logs); ?> record(s)</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Date/Time</th>
                        <th>User</th>
                        <th>Role</th>
                        <th>Module</th>
                        <th>Action</th>
                        <th>Details</th>
                        <th>IP</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($logs)): ?>
                        <tr><td colspan="8" class="text-center text-muted py-4">No activity records found.</td></tr>
                    <?php else: foreach ($logs as $i => $log): ?>
                        <tr>
                            <td><?php echo $i + 1; ?></td>
                            <td><?php echo format_datetime($log['created_at']); ?></td>
                            <td>
                                <div class="fw-semibold"><?php echo e($log['user_name'] ?: 'Unknown/User Deleted'); ?></div>
                                <div class="small text-muted"><?php echo e($log['username'] ?: ''); ?></div>
                            </td>
                            <td><?php echo $log['role'] ? e(role_label($log['role'])) : '-'; ?></td>
                            <td><span class="badge" style="background:var(--primary-pale);color:var(--primary);"><?php echo e($log['module']); ?></span></td>
                            <td><?php echo e($log['action']); ?></td>
                            <td class="small"><?php echo e($log['details'] ?: '-'); ?></td>
                            <td class="small text-muted"><?php echo e($log['ip_address'] ?: '-'); ?></td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>


