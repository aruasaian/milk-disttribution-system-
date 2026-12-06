<?php
/**
 * Vercel single-entry router.
 *
 * Vercel Hobby plan allows max 12 Serverless Functions per deployment.
 * This project has many PHP pages, so we route all requests through one function.
 */

$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/';
$uri = rawurldecode($uri);

if ($uri === '' || $uri === '/') {
    $uri = '/index.php';
}

// Normalize directory requests
if (substr($uri, -1) === '/') {
    $uri .= 'index.php';
}

// Basic traversal/block checks
if (strpos($uri, '..') !== false) {
    http_response_code(400);
    echo 'Bad request';
    exit;
}

$root = realpath(__DIR__ . '/..');
if ($root === false) {
    http_response_code(500);
    echo 'Server configuration error';
    exit;
}

// Block sensitive/internal paths from direct web execution
$blockedPrefixes = ['/config/', '/includes/', '/database/', '/.git/', '/api/'];
foreach ($blockedPrefixes as $prefix) {
    if (strpos($uri, $prefix) === 0) {
        http_response_code(404);
        echo 'Not found';
        exit;
    }
}
$blockedFiles = ['/.env', '/.gitignore', '/.dockerignore', '/Dockerfile', '/docker-compose.yml', '/vercel.json', '/README.md'];
foreach ($blockedFiles as $file) {
    if ($uri === $file) {
        http_response_code(404);
        echo 'Not found';
        exit;
    }
}

$target = realpath($root . $uri);
if ($target === false && is_dir($root . $uri)) {
    $uri = rtrim($uri, '/') . '/index.php';
    $target = realpath($root . $uri);
}

$allowedRoot = $root . DIRECTORY_SEPARATOR;
if ($target === false || !is_file($target) || strpos($target, $allowedRoot) !== 0) {
    http_response_code(404);
    echo 'Not found';
    exit;
}

$ext = strtolower(pathinfo($target, PATHINFO_EXTENSION));
if ($ext !== 'php') {
    // Static files should normally be served by Vercel filesystem routing.
    $mime = 'application/octet-stream';
    if (function_exists('mime_content_type')) {
        $detected = @mime_content_type($target);
        if (is_string($detected) && $detected !== '') {
            $mime = $detected;
        }
    }
    header('Content-Type: ' . $mime);
    readfile($target);
    exit;
}

// Make the app see the requested script path (helps base URL/helpers).
$_SERVER['SCRIPT_NAME'] = $uri;
$_SERVER['PHP_SELF'] = $uri;

chdir(dirname($target));
require $target;
