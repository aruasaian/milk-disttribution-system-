<?php
require_once __DIR__ . '/includes/auth.php';

if (is_logged_in()) {
    redirect(app_base_url() . '/dashboard.php');
}

$error = '';
$identifier = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identifier = trim($_POST['identifier'] ?? '');
    $password = $_POST['password'] ?? '';
    $token = $_POST['csrf_token'] ?? '';

    if (!is_string($token) || !hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        $error = 'Invalid request. Please refresh and try again.';
    } elseif ($identifier === '' || $password === '') {
        $error = 'Please enter your username/email and password.';
    } else {
        $stmt = $pdo->prepare('SELECT id, username, email, password_hash, full_name, role, status FROM users WHERE (username = ? OR email = ?) LIMIT 1');
        $stmt->execute([$identifier, $identifier]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password_hash'])) {
            $error = 'Invalid username/email or password.';
        } elseif ($user['status'] !== 'active') {
            $error = 'Your account is inactive. Please contact the administrator.';
        } else {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int)$user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['email'] = $user['email'];

            $upd = $pdo->prepare('UPDATE users SET last_login = ' . sql_now() . ' WHERE id = ?');
            $upd->execute([$user['id']]);

            log_activity($pdo, (int)$user['id'], 'Login', 'Authentication', 'User logged in successfully.');
            set_flash('success', 'Welcome back, ' . $user['full_name'] . '!');
            redirect(app_base_url() . '/dashboard.php');
        }
    }
}

$settings = [];
try { $settings = get_all_settings($pdo); } catch (Throwable $e) { $settings = []; }
$coopName = $settings['cooperative_name'] ?? 'Green Valley Dairy Cooperative';
$systemName = $settings['system_name'] ?? 'Milk Collection Management System';
$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | <?php echo e($systemName); ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <link href="<?php echo e(app_base_url()); ?>/assets/css/style.css" rel="stylesheet">
</head>
<body>
<div class="login-page">
    <div class="login-wrap">
        <div class="login-panel">
            <div class="panel-brand">
                <div class="panel-brand-icon"><i class="fa-solid fa-cow"></i></div>
                <div>
                    <div style="font-size:20px;font-weight:800;line-height:1.2;">Green Valley</div>
                    <div style="font-size:12px;color:rgba(255,255,255,0.75);margin-top:3px;">Dairy Cooperative</div>
                </div>
            </div>
            <h1>Milk Collection<br>Management System</h1>
            <p>Manage farmers, record daily milk deliveries, track quality, and process payments in one secure, reliable platform.</p>
            <div class="login-feature">
                <div class="login-feature-icon"><i class="fa-solid fa-shield-halved"></i></div>
                <span>Secure role-based access for administrators, collectors, and accountants</span>
            </div>
            <div class="login-feature">
                <div class="login-feature-icon"><i class="fa-solid fa-chart-line"></i></div>
                <span>Real-time collection tracking and payment reporting</span>
            </div>
            <div class="login-feature">
                <div class="login-feature-icon"><i class="fa-solid fa-database"></i></div>
                <span>Reliable PostgreSQL/Supabase data storage with accurate records</span>
            </div>
        </div>
        <div class="login-form-panel">
            <div class="login-form-header">
                <span class="badge-soft"><i class="fa-solid fa-lock me-1"></i> SECURE LOGIN</span>
                <h2>Welcome Back</h2>
                <p>Sign in to access your dashboard and manage operations.</p>
            </div>

            <?php if ($flash): ?>
                <div class="alert alert-<?php echo e($flash['type']); ?> alert-dismissible fade show" role="alert">
                    <?php echo e($flash['message']); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert alert-danger"><?php echo e($error); ?></div>
            <?php endif; ?>

            <form method="post" action="" class="login-form" novalidate>
                <?php echo csrf_field(); ?>
                <div class="mb-3">
                    <label for="identifier" class="form-label">Username or Email</label>
                    <div class="input-icon-wrap">
                        <span class="input-icon"><i class="fa-regular fa-user"></i></span>
                        <input type="text" class="form-control" id="identifier" name="identifier" value="<?php echo e($identifier); ?>" placeholder="Enter your username or email" required autofocus>
                    </div>
                </div>
                <div class="mb-3">
                    <label for="password" class="form-label">Password</label>
                    <div class="input-icon-wrap">
                        <span class="input-icon"><i class="fa-solid fa-lock"></i></span>
                        <input type="password" class="form-control" id="password" name="password" placeholder="Enter your password" required>
                    </div>
                </div>
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="remember" disabled>
                        <label class="form-check-label text-muted" for="remember">Remember me</label>
                    </div>
                    <span class="small text-muted">Contact admin for password reset</span>
                </div>
                <button type="submit" class="btn btn-primary btn-login">
                    <i class="fa-solid fa-right-to-bracket me-2"></i>Sign In
                </button>
            </form>

            <div class="login-footer-note">
                <i class="fa-solid fa-circle-info me-1"></i>
                Default admin: <strong>admin</strong> / <strong>Admin@123</strong>
            </div>
            <div class="login-footer-note mt-2">&copy; <?php echo date('Y'); ?> <?php echo e($coopName); ?></div>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>


