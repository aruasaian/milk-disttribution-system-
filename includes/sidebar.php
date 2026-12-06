<?php
$base = app_base_url();
$user = current_user();
$role = $user['role'] ?? '';
$coopName = $coopName ?? 'Green Valley Dairy';
?>
<aside class="sidebar" id="appSidebar">
    <div class="sidebar-brand">
        <div class="brand-icon">
            <i class="fa-solid fa-cow"></i>
        </div>
        <div class="brand-text">
            <div class="brand-name">Green Valley</div>
            <div class="brand-sub">Dairy Cooperative</div>
        </div>
    </div>

    <div class="sidebar-section-label">MAIN MENU</div>
    <nav class="sidebar-nav">
        <a class="nav-link <?php echo active_nav('dashboard'); ?>" href="<?php echo e($base); ?>/dashboard.php">
            <span class="nav-icon"><i class="fa-solid fa-gauge-high"></i></span>
            <span class="nav-text">Dashboard</span>
        </a>
        <a class="nav-link <?php echo active_nav('farmers'); ?>" href="<?php echo e($base); ?>/farmers/index.php">
            <span class="nav-icon"><i class="fa-solid fa-users"></i></span>
            <span class="nav-text">Farmers</span>
        </a>
        <a class="nav-link <?php echo active_nav('collections'); ?>" href="<?php echo e($base); ?>/collections/index.php">
            <span class="nav-icon"><i class="fa-solid fa-bottle-droplet"></i></span>
            <span class="nav-text">Milk Collections</span>
        </a>
        <a class="nav-link <?php echo active_nav('quality'); ?>" href="<?php echo e($base); ?>/quality/index.php">
            <span class="nav-icon"><i class="fa-solid fa-vial-circle-check"></i></span>
            <span class="nav-text">Milk Quality</span>
        </a>
        <a class="nav-link <?php echo active_nav('payments'); ?>" href="<?php echo e($base); ?>/payments/index.php">
            <span class="nav-icon"><i class="fa-solid fa-money-bill-wave"></i></span>
            <span class="nav-text">Payments</span>
        </a>
        <a class="nav-link <?php echo active_nav('reports'); ?>" href="<?php echo e($base); ?>/reports/index.php">
            <span class="nav-icon"><i class="fa-solid fa-chart-column"></i></span>
            <span class="nav-text">Reports</span>
        </a>

        <?php if ($role === 'admin'): ?>
        <div class="sidebar-section-label mt-3">ADMINISTRATION</div>
        <a class="nav-link <?php echo active_nav('users'); ?>" href="<?php echo e($base); ?>/users/index.php">
            <span class="nav-icon"><i class="fa-solid fa-user-shield"></i></span>
            <span class="nav-text">User Management</span>
        </a>
        <a class="nav-link <?php echo active_nav('settings'); ?>" href="<?php echo e($base); ?>/settings/index.php">
            <span class="nav-icon"><i class="fa-solid fa-gear"></i></span>
            <span class="nav-text">Settings</span>
        </a>
        <?php endif; ?>
    </nav>

    <div class="sidebar-footer">
        <div class="sidebar-user">
            <div class="sidebar-user-avatar"><i class="fa-solid fa-user"></i></div>
            <div class="sidebar-user-info">
                <div class="sidebar-user-name"><?php echo e($user['full_name'] ?? 'User'); ?></div>
                <div class="sidebar-user-role"><?php echo e(role_label($role)); ?></div>
            </div>
        </div>
        <a class="btn btn-logout" href="<?php echo e($base); ?>/logout.php">
            <i class="fa-solid fa-right-from-bracket me-2"></i>Logout
        </a>
    </div>
</aside>
<div class="sidebar-overlay" id="sidebarOverlay"></div>
