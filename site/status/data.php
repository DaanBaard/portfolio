<?php
/** Vers overzicht voor /status/ (wordt elke minuut door de pagina opgehaald). */
declare(strict_types=1);
require __DIR__ . '/../inc/bootstrap.php';
require __DIR__ . '/../inc/status.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex');

$overview = status_overview(($_GET['nu'] ?? '') === '1');
echo json_encode([
    'html' => status_rows_html($overview),
    'summary' => status_summary($overview),
    'checked_at' => date('c', $overview['checked_at']),
    'checked_time' => date('H:i:s', $overview['checked_at']),
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
