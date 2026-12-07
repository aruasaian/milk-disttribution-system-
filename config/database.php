<?php
/**
 * Database configuration for Milk Collection Management System
 * Primary database: PostgreSQL (Supabase-compatible)
 */

$dbUrl = getenv('DATABASE_URL') ?: getenv('POSTGRES_URL') ?: getenv('SUPABASE_DB_URL') ?: '';
$dbUrlParts = $dbUrl ? (parse_url($dbUrl) ?: []) : [];
$dbUrlPath = isset($dbUrlParts['path']) ? ltrim((string)$dbUrlParts['path'], '/') : '';

$host = getenv('DB_HOST') ?: getenv('PGHOST') ?: getenv('POSTGRES_HOST') ?: getenv('SUPABASE_DB_HOST') ?: ($dbUrlParts['host'] ?? 'localhost');
$port = getenv('DB_PORT') ?: getenv('PGPORT') ?: getenv('POSTGRES_PORT') ?: (isset($dbUrlParts['port']) ? (string)$dbUrlParts['port'] : '5432');
$name = getenv('DB_NAME') ?: getenv('PGDATABASE') ?: getenv('POSTGRES_DB') ?: getenv('SUPABASE_DB_NAME') ?: ($dbUrlPath !== '' ? $dbUrlPath : 'milk_management_db');
$user = getenv('DB_USER') ?: getenv('PGUSER') ?: getenv('POSTGRES_USER') ?: getenv('SUPABASE_DB_USER') ?: (isset($dbUrlParts['user']) ? urldecode((string)$dbUrlParts['user']) : 'postgres');
$passEnv = getenv('DB_PASS');
if ($passEnv === false) $passEnv = getenv('PGPASSWORD');
if ($passEnv === false) $passEnv = getenv('POSTGRES_PASSWORD');
if ($passEnv === false) $passEnv = getenv('SUPABASE_DB_PASSWORD');
$pass = $passEnv !== false ? $passEnv : (isset($dbUrlParts['pass']) ? urldecode((string)$dbUrlParts['pass']) : '');

// SSL mode: set DB_SSLMODE/PGSSLMODE explicitly when needed.
// Default to 'require' for Supabase hosts; prefer non-SSL for localhost/local docker.
$sslmode = getenv('DB_SSLMODE') ?: getenv('PGSSLMODE') ?: '';
if ($sslmode === '' && (str_contains($host, 'supabase.co') || str_contains($host, 'pooler.supabase.com'))) {
    $sslmode = 'require';
}
if ($sslmode === '' && ($host === 'localhost' || $host === '127.0.0.1' || $host === 'db')) {
    $sslmode = 'disable';
}

define('DB_HOST', $host);
define('DB_PORT', (string)$port);
define('DB_NAME', $name);
define('DB_USER', $user);
define('DB_PASS', $pass);
define('DB_SSLMODE', $sslmode);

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
    $dsn = 'pgsql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME;
    if (DB_SSLMODE !== '') {
        $dsn .= ';sslmode=' . DB_SSLMODE;
    }
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    // Ensure timestamps behave consistently.
    $pdo->exec("SET TIME ZONE 'Africa/Nairobi'");
} catch (PDOException $e) {
    error_log('Database connection failed: ' . $e->getMessage());
    http_response_code(500);
    die('<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><title>Database Error</title>
    <style>body{font-family:Arial,sans-serif;background:#F4F7F4;display:flex;align-items:center;justify-content:center;height:100vh;margin:0;}
    .box{background:#fff;padding:32px 40px;border-radius:10px;box-shadow:0 4px 16px rgba(0,0,0,.08);max-width:560px;text-align:center;border-top:5px solid #176B3A;}
    h2{color:#176B3A;margin-top:0;}p{color:#333;line-height:1.6;}code{background:#E5F3E9;padding:2px 6px;border-radius:4px;}</style></head>
    <body><div class="box"><h2>Database Connection Failed</h2>
    <p>Could not connect to PostgreSQL database <code>' . htmlspecialchars(DB_NAME) . '</code> on <code>' . htmlspecialchars(DB_HOST) . '</code>.</p>
    <p style="font-size:13px;color:#666;">Set <code>DB_HOST</code>, <code>DB_PORT</code>, <code>DB_NAME</code>, <code>DB_USER</code>, <code>DB_PASS</code> (or <code>DATABASE_URL</code>) and import <code>database/milk_management_db.sql</code> into PostgreSQL/Supabase.</p></div></body></html>');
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
