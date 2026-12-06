<?php
/**
 * Database configuration for Milk Collection Management System
 * Primary database: MySQL (milk_management_db)
 */

$dbUrl = getenv('DATABASE_URL') ?: getenv('MYSQL_URL') ?: getenv('MYSQL_PRIVATE_URL') ?: '';
$dbUrlParts = $dbUrl ? (parse_url($dbUrl) ?: []) : [];
$dbUrlPath = isset($dbUrlParts['path']) ? ltrim((string)$dbUrlParts['path'], '/') : '';

define('DB_HOST', getenv('DB_HOST') ?: getenv('MYSQLHOST') ?: getenv('MYSQL_HOST') ?: ($dbUrlParts['host'] ?? 'localhost'));
define('DB_PORT', getenv('DB_PORT') ?: getenv('MYSQLPORT') ?: getenv('MYSQL_PORT') ?: (isset($dbUrlParts['port']) ? (string)$dbUrlParts['port'] : '3306'));
define('DB_NAME', getenv('DB_NAME') ?: getenv('MYSQLDATABASE') ?: getenv('MYSQL_DATABASE') ?: ($dbUrlPath !== '' ? $dbUrlPath : 'milk_management_db'));
define('DB_USER', getenv('DB_USER') ?: getenv('MYSQLUSER') ?: getenv('MYSQL_USER') ?: (isset($dbUrlParts['user']) ? urldecode((string)$dbUrlParts['user']) : 'root'));
$dbPassEnv = getenv('DB_PASS');
$mysqlPassEnv = getenv('MYSQLPASSWORD');
if ($mysqlPassEnv === false) $mysqlPassEnv = getenv('MYSQL_PASSWORD');
define('DB_PASS', $dbPassEnv !== false ? $dbPassEnv : ($mysqlPassEnv !== false ? $mysqlPassEnv : (isset($dbUrlParts['pass']) ? urldecode((string)$dbUrlParts['pass']) : '')));
define('DB_CHARSET', 'utf8mb4');

date_default_timezone_set('Africa/Nairobi');

// Vercel/serverless: use /tmp for PHP sessions (ephemeral)
if (getenv('VERCEL') || getenv('LAMBDA_TASK_ROOT')) {
    $sessPath = '/tmp/php_sessions';
    if (!is_dir($sessPath)) {
        @mkdir($sessPath, 0777, true);
    }
    if (is_dir($sessPath) && is_writable($sessPath)) {
        session_save_path($sessPath);
    }
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
} catch (PDOException $e) {
    error_log('Database connection failed: ' . $e->getMessage());
    http_response_code(500);
    die('<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><title>Database Error</title>
    <style>body{font-family:Arial,sans-serif;background:#F4F7F4;display:flex;align-items:center;justify-content:center;height:100vh;margin:0;}
    .box{background:#fff;padding:32px 40px;border-radius:10px;box-shadow:0 4px 16px rgba(0,0,0,.08);max-width:520px;text-align:center;border-top:5px solid #176B3A;}
    h2{color:#176B3A;margin-top:0;}p{color:#333;line-height:1.6;}code{background:#E5F3E9;padding:2px 6px;border-radius:4px;}</style></head>
    <body><div class="box"><h2>Database Connection Failed</h2>
    <p>Could not connect to <code>' . htmlspecialchars(DB_NAME) . '</code>.</p>
    <p style="font-size:13px;color:#666;">Check your database settings. For XAMPP, start MySQL and import <code>database/milk_management_db.sql</code>. For Vercel/Docker, set <code>DB_HOST</code>, <code>DB_NAME</code>, <code>DB_USER</code>, <code>DB_PASS</code> environment variables to a hosted MySQL database.</p></div></body></html>');
}

/**
 * Helper: fetch a single system setting
 */
function get_setting(PDO $pdo, string $key, $default = '') {
    static $cache = [];
    if (array_key_exists($key, $cache)) {
        return $cache[$key];
    }
    $stmt = $pdo->prepare('SELECT setting_value FROM system_settings WHERE setting_key = ? LIMIT 1');
    $stmt->execute([$key]);
    $row = $stmt->fetch();
    $cache[$key] = $row ? $row['setting_value'] : $default;
    return $cache[$key];
}

/**
 * Helper: fetch all settings as associative array
 */
function get_all_settings(PDO $pdo): array {
    $stmt = $pdo->query('SELECT setting_key, setting_value FROM system_settings');
    $settings = [];
    foreach ($stmt->fetchAll() as $row) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }
    return $settings;
}
