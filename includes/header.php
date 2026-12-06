<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/auth.php';

$base = app_base_url();
$settings = [];
try {
    $settings = get_all_settings($pdo);
} catch (Throwable $e) {
    $settings = [];
}
$coopName = $settings['cooperative_name'] ?? 'Green Valley Dairy Cooperative';
$systemName = $settings['system_name'] ?? 'Milk Collection Management System';
$currency = $settings['currency'] ?? 'KES';
$user = current_user();
$pageTitle = $pageTitle ?? 'Dashboard';
$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo e($pageTitle); ?> | <?php echo e($systemName); ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <link href="<?php echo e($base); ?>/assets/css/style.css" rel="stylesheet">
</head>
<body>
<div class="app-shell">
    <?php include __DIR__ . '/sidebar.php'; ?>
    <div class="main-wrap">
        <header class="topbar">
            <div class="topbar-left">
                <button class="btn btn-link sidebar-toggle d-lg-none" id="sidebarToggle" aria-label="Toggle menu">
                    <i class="fa-solid fa-bars"></i>
                </button>
                <div>
                    <div class="topbar-system-name"><?php echo e($systemName); ?></div>
                    <div class="topbar-page-title"><?php echo e($pageTitle); ?></div>
                </div>
            </div>
            <div class="topbar-right">
                <div class="topbar-date d-none d-md-flex">
                    <i class="fa-regular fa-calendar"></i>
                    <span><?php echo date('l, d M Y'); ?></span>
                </div>
                <div class="topbar-icon" title="Notifications">
                    <i class="fa-regular fa-bell"></i>
                    <span class="notif-dot"></span>
                </div>
                <div class="dropdown">
                    <button class="btn user-menu-btn dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <span class="user-avatar"><i class="fa-solid fa-user"></i></span>
                        <span class="user-meta d-none d-sm-inline">
                            <span class="user-name"><?php echo e($user['full_name'] ?? 'User'); ?></span>
                            <span class="user-role"><?php echo e(role_label($user['role'] ?? '')); ?></span>
                        </span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                        <li class="dropdown-header">
                            <div class="fw-semibold"><?php echo e($user['full_name'] ?? ''); ?></div>
                            <div class="small text-muted"><?php echo e($user['email'] ?? ''); ?></div>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="<?php echo e($base); ?>/settings/index.php"><i class="fa-solid fa-gear me-2 text-success"></i>Settings</a></li>
                        <li><a class="dropdown-item" href="<?php echo e($base); ?>/logout.php"><i class="fa-solid fa-right-from-bracket me-2 text-danger"></i>Logout</a></li>
                    </ul>
                </div>
            </div>
        </header>
        <main class="page-content">
            <?php if ($flash): ?>
                <div class="container-fluid pt-3">
                    <div class="alert alert-<?php echo e($flash['type']); ?> alert-dismissible fade show shadow-sm" role="alert">
                        <?php echo e($flash['message']); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                </div>
            <?php endif; ?>
