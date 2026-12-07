<?php
/**
 * Database configuration for Milk Collection Management System
 * Supports MySQL (XAMPP default) and PostgreSQL/Supabase (env vars)
 */

date_default_timezone_set('Africa/Nairobi');

if (getenv('VERCEL') || getenv('LAMBDA_TASK_ROOT')) {
    $sessPath = '/tmp/php_sessions';
    if (!is_dir($sessPath)) { @mkdir($sessPath, 0777, true); }
    if (is_dir($sessPath) && is_writable($sessPath)) { session_save_path($sessPath); }
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$driver = strtolower(getenv('DB_DRIVER') ?: ((getenv('DB_HOST') && (str_contains((string)getenv('DB_HOST'), 'supabase.co') || str_contains((string)getenv('DB_HOST'), 'pooler.supabase.com'))) || getenv('DATABASE_URL') || getenv('SUPABASE_DB_URL') || getenv('PGHOST') ? 'pgsql' : 'mysql'));

$opts = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false];

try {
    if ($driver === 'pgsql' || $driver === 'postgres' || $driver === 'postgresql') {
        $dbUrl = getenv('DATABASE_URL') ?: getenv('POSTGRES_URL') ?: getenv('SUPABASE_DB_URL') ?: '';
        $dbUrlParts = $dbUrl ? (parse_url($dbUrl) ?: []) : [];
        $dbUrlPath = isset($dbUrlParts['path']) ? ltrim((string)$dbUrlParts['path'], '/') : '';
        $host = getenv('DB_HOST') ?: getenv('PGHOST') ?: getenv('POSTGRES_HOST') ?: getenv('SUPABASE_DB_HOST') ?: ($dbUrlParts['host'] ?? 'localhost');
        $port = getenv('DB_PORT') ?: getenv('PGPORT') ?: getenv('POSTGRES_PORT') ?: (isset($dbUrlParts['port']) ? (string)$dbUrlParts['port'] : '5432');
        $name = getenv('DB_NAME') ?: getenv('PGDATABASE') ?: getenv('POSTGRES_DB') ?: getenv('SUPABASE_DB_NAME') ?: ($dbUrlPath !== '' ? $dbUrlPath : 'postgres');
        $user = getenv('DB_USER') ?: getenv('PGUSER') ?: getenv('POSTGRES_USER') ?: getenv('SUPABASE_DB_USER') ?: (isset($dbUrlParts['user']) ? urldecode((string)$dbUrlParts['user']) : 'postgres');
        $passEnv = getenv('DB_PASS'); if ($passEnv === false) $passEnv = getenv('PGPASSWORD'); if ($passEnv === false) $passEnv = getenv('POSTGRES_PASSWORD'); if ($passEnv === false) $passEnv = getenv('SUPABASE_DB_PASSWORD');
        $pass = $passEnv !== false ? $passEnv : (isset($dbUrlParts['pass']) ? urldecode((string)$dbUrlParts['pass']) : '');
        $sslmode = getenv('DB_SSLMODE') ?: getenv('PGSSLMODE') ?: '';
        if ($sslmode === '' && isset($dbUrlParts['query'])) {
            parse_str($dbUrlParts['query'], $q);
            if (!empty($q['sslmode'])) $sslmode = (string)$q['sslmode'];
        }
        if ($sslmode === '' && (str_contains($host, 'supabase.co') || str_contains($host, 'pooler.supabase.com') || getenv('VERCEL'))) $sslmode = 'require';
        $dsn = 'pgsql:host=' . $host . ';port=' . $port . ';dbname=' . $name . ($sslmode !== '' ? ';sslmode=' . $sslmode : '');
        $pdo = new PDO($dsn, $user, $pass, $opts);
        $pdo->exec("SET TIME ZONE 'Africa/Nairobi'");
        define('DB_HOST', $host); define('DB_PORT', (string)$port); define('DB_NAME', $name); define('DB_USER', $user); define('DB_PASS', $pass);
    } else {
        $dbUrl = getenv('DATABASE_URL') ?: getenv('MYSQL_URL') ?: getenv('MYSQL_PRIVATE_URL') ?: '';
        $dbUrlParts = $dbUrl ? (parse_url($dbUrl) ?: []) : [];
        $dbUrlPath = isset($dbUrlParts['path']) ? ltrim((string)$dbUrlParts['path'], '/') : '';
        $host = getenv('DB_HOST') ?: getenv('MYSQLHOST') ?: getenv('MYSQL_HOST') ?: ($dbUrlParts['host'] ?? 'localhost');
        $port = getenv('DB_PORT') ?: getenv('MYSQLPORT') ?: getenv('MYSQL_PORT') ?: (isset($dbUrlParts['port']) ? (string)$dbUrlParts['port'] : '3306');
        $name = getenv('DB_NAME') ?: getenv('MYSQLDATABASE') ?: getenv('MYSQL_DATABASE') ?: ($dbUrlPath !== '' ? $dbUrlPath : 'milk_management_db');
        $user = getenv('DB_USER') ?: getenv('MYSQLUSER') ?: getenv('MYSQL_USER') ?: (isset($dbUrlParts['user']) ? urldecode((string)$dbUrlParts['user']) : 'root');
        $passEnv = getenv('DB_PASS'); $mysqlPassEnv = getenv('MYSQLPASSWORD'); if ($mysqlPassEnv === false) $mysqlPassEnv = getenv('MYSQL_PASSWORD');
        $pass = $passEnv !== false ? $passEnv : ($mysqlPassEnv !== false ? $mysqlPassEnv : (isset($dbUrlParts['pass']) ? urldecode((string)$dbUrlParts['pass']) : ''));
        $dsn = 'mysql:host=' . $host . ';port=' . $port . ';dbname=' . $name . ';charset=utf8mb4';
        $pdo = new PDO($dsn, $user, $pass, $opts);
        define('DB_HOST', $host); define('DB_PORT', (string)$port); define('DB_NAME', $name); define('DB_USER', $user); define('DB_PASS', $pass);
    }
} catch (PDOException $e) {
    error_log('Database connection failed: ' . $e->getMessage());
    http_response_code(500);
    $dbName = defined('DB_NAME') ? DB_NAME : 'database';
    $dbHost = defined('DB_HOST') ? DB_HOST : 'localhost';
    $dbDriver = $driver ?: 'mysql';
    die('<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><title>Database Error</title>
    <style>body{font-family:Arial,sans-serif;background:#F4F7F4;display:flex;align-items:center;justify-content:center;height:100vh;margin:0;}
    .box{background:#fff;padding:32px 40px;border-radius:10px;box-shadow:0 4px 16px rgba(0,0,0,.08);max-width:560px;text-align:center;border-top:5px solid #176B3A;}
    h2{color:#176B3A;margin-top:0;}p{color:#333;line-height:1.6;}code{background:#E5F3E9;padding:2px 6px;border-radius:4px;}</style></head>
    <body><div class="box"><h2>Database Connection Failed</h2>
    <p>Could not connect to <code>' . htmlspecialchars($dbName) . '</code> on <code>' . htmlspecialchars($dbHost) . '</code> (driver: <code>' . htmlspecialchars($dbDriver) . '</code>).</p>
    <p style="font-size:13px;color:#666;">For local XAMPP (MySQL), start Apache+MySQL and import <code>database/milk_management_db.sql</code>. For Supabase/PostgreSQL, set <code>DB_DRIVER=pgsql</code> and DB env vars / <code>DATABASE_URL</code>.</p></div></body></html>');
}

function get_setting(PDO $pdo, string $key, $default = '') {
    try {
        $stmt = $pdo->prepare('SELECT setting_value FROM system_settings WHERE setting_key = ? LIMIT 1');
        $stmt->execute([$key]);
        $row = $stmt->fetch();
        if ($row && $row['setting_value'] !== null && $row['setting_value'] !== '') {
            return $row['setting_value'];
        }
    } catch (Throwable $e) {
        // Settings table may not exist yet during setup
    }
    return $default;
}

function db_driver(): string {
    global $pdo;
    try { return strtolower((string)$pdo->getAttribute(PDO::ATTR_DRIVER_NAME)); } catch (Throwable $e) { return 'mysql'; }
}
function db_is_pgsql(): bool { return db_driver() === 'pgsql'; }
function sql_now(): string { return db_is_pgsql() ? 'CURRENT_TIMESTAMP' : 'NOW()'; }
function sql_today(): string { return db_is_pgsql() ? 'CURRENT_DATE' : 'CURDATE()'; }

function get_all_settings(PDO $pdo): array {
    $defaults = [
        'cooperative_name' => 'Milk Cooperative',
        'cooperative_logo' => '',
        'contact_email' => '',
        'contact_phone' => '',
        'contact_address' => '',
        'default_milk_price' => '55.00',
        'currency' => 'KES',
        'payment_terms' => 'Payments are calculated based on accepted milk deliveries only.',
        'system_name' => 'Milk Collection Management System',
    ];
    try {
        $rows = $pdo->query('SELECT setting_key, setting_value FROM system_settings')->fetchAll();
        foreach ($rows as $row) {
            $defaults[$row['setting_key']] = $row['setting_value'];
        }
    } catch (Throwable $e) {
        // fallback to defaults
    }
    return $defaults;
}
