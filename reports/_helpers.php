<?php
function report_period_label(string $from, string $to): string {
    if ($from && $to) return format_date($from) . ' to ' . format_date($to);
    if ($from) return 'From ' . format_date($from);
    if ($to) return 'Up to ' . format_date($to);
    return 'All time';
}

function csv_output(string $filename, array $headers, array $rows): void {
    if (ob_get_length()) { ob_end_clean(); }
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Pragma: no-cache');
    header('Expires: 0');
    $out = fopen('php://output', 'w');
    // UTF-8 BOM for Excel
    fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));
    fputcsv($out, $headers);
    foreach ($rows as $row) {
        fputcsv($out, $row);
    }
    fclose($out);
    exit;
}

function google_sheets_export(PDO $pdo, string $reportName, array $headers, array $rows): void {
    $url = trim((string)get_setting($pdo, 'google_sheets_webhook_url', ''));
    if ($url === '') {
        set_flash('warning', 'Google Sheets webhook URL is not configured. Add it in Settings to enable this export.');
        return;
    }

    $payload = json_encode([
        'report' => $reportName,
        'generated_at' => date('c'),
        'headers' => $headers,
        'rows' => array_values($rows),
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

    if ($payload === false) {
        set_flash('danger', 'Google Sheets export failed: could not encode report data.');
        return;
    }

    if (!function_exists('curl_init')) {
        set_flash('danger', 'Google Sheets export failed: cURL is not enabled on this server.');
        return;
    }

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json', 'Accept: application/json']);
    curl_setopt($ch, CURLOPT_TIMEOUT, 20);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    $resp = curl_exec($ch);
    $err = curl_error($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($err) {
        set_flash('danger', 'Google Sheets export failed: ' . $err);
        return;
    }
    if ($code >= 400) {
        set_flash('danger', 'Google Sheets export failed (HTTP ' . $code . '). Check the webhook URL.');
        return;
    }

    set_flash('success', 'Report data sent to Google Sheets successfully.');
}
