<?php
/**
 * Authentication and helper functions
 */
require_once __DIR__ . '/../config/database.php';

function is_logged_in(): bool {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function app_base_url(): string {
    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    $parts = explode('/', trim($script, '/'));
    $known = ['farmers','collections','quality','payments','reports','users','settings','config','includes','assets','database'];
    $baseParts = [];
    foreach ($parts as $part) {
        if (in_array($part, $known, true)) break;
        if (substr($part, -4) === '.php') break;
        $baseParts[] = $part;
    }
    $base = '/' . implode('/', $baseParts);
    return rtrim($base, '/');
}

function require_login(): void {
    if (!is_logged_in()) {
        $base = app_base_url();
        header('Location: ' . $base . '/login.php');
        exit;
    }
}

function current_user(): ?array {
    if (!is_logged_in()) return null;
    return [
        'id'        => (int) $_SESSION['user_id'],
        'username'  => $_SESSION['username'] ?? '',
        'full_name' => $_SESSION['full_name'] ?? '',
        'role'      => $_SESSION['role'] ?? '',
        'email'     => $_SESSION['email'] ?? '',
    ];
}

function e($value): string {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function sanitize(string $value): string {
    return trim($value);
}

function redirect(string $path): void {
    header('Location: ' . $path);
    exit;
}

function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string {
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): bool {
    $token = $_POST['csrf_token'] ?? '';
    return is_string($token) && hash_equals($_SESSION['csrf_token'] ?? '', $token);
}

function require_csrf(): void {
    if (!verify_csrf()) {
        http_response_code(400);
        die('Invalid CSRF token. Please go back and try again.');
    }
}

function set_flash(string $type, string $message): void {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function get_flash(): ?array {
    if (!empty($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

function log_activity(PDO $pdo, ?int $userId, string $action, string $module, string $details = ''): void {
    try {
        $stmt = $pdo->prepare('INSERT INTO activity_logs (user_id, action, module, details, ip_address) VALUES (?, ?, ?, ?, ?)');
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $stmt->execute([$userId, $action, $module, $details, $ip]);
    } catch (Throwable $e) {
        error_log('Activity log failed: ' . $e->getMessage());
    }
}

function format_money($amount): string {
    return number_format((float)$amount, 2);
}

function format_date(?string $date): string {
    if (!$date) return '-';
    $ts = strtotime($date);
    return $ts ? date('d M Y', $ts) : e($date);
}

function format_datetime(?string $dt): string {
    if (!$dt) return '-';
    $ts = strtotime($dt);
    return $ts ? date('d M Y, h:i A', $ts) : e($dt);
}

function old(string $key, $default = ''): string {
    return e($_POST[$key] ?? $default);
}

function active_nav(string $name): string {
    global $activePage;
    return (isset($activePage) && $activePage === $name) ? 'active' : '';
}

function require_post(): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        die('Method not allowed.');
    }
}

function require_role(array $roles): void {
    require_login();
    $user = current_user();
    if (!$user || !in_array($user['role'], $roles, true)) {
        http_response_code(403);
        $base = app_base_url();
        $pageTitle = 'Access Denied';
        $activePage = '';
        include __DIR__ . '/header.php';
        echo '<div class="content-wrapper"><div class="container-fluid py-4"><div class="alert alert-danger shadow-sm"><i class="fa-solid fa-triangle-exclamation me-2"></i>You do not have permission to access this page.</div><a href="' . e($base) . '/dashboard.php" class="btn btn-success">Back to Dashboard</a></div></div>';
        include __DIR__ . '/footer.php';
        exit;
    }
}

function role_label(string $role): string {
    $map = ['admin' => 'Administrator', 'collector' => 'Milk Collector', 'accountant' => 'Accountant'];
    return $map[$role] ?? ucfirst($role);
}

function status_badge(string $status): string {
    $status = strtolower($status);
    $map = [
        'active' => 'success',
        'inactive' => 'secondary',
        'accepted' => 'success',
        'rejected' => 'danger',
        'pending' => 'warning',
        'paid' => 'success',
        'partial' => 'warning',
    ];
    $class = $map[$status] ?? 'secondary';
    return '<span class="badge badge-status bg-' . $class . '">' . e(ucfirst($status)) . '</span>';
}

function generate_farmer_code(PDO $pdo): string {
    $stmt = $pdo->query("SELECT MAX(id) AS max_id FROM farmers");
    $row = $stmt->fetch();
    $next = ((int)($row['max_id'] ?? 0)) + 1;
    return 'FRM-' . str_pad((string)$next, 4, '0', STR_PAD_LEFT);
}
