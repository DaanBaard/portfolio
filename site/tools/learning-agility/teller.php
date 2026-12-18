<?php
/**
 * Teller voor de Learning Agility Scan: telt hoe vaak de scan volledig is ingevuld.
 * Slaat alleen een getal op (in de tabel settings), geen antwoorden en geen gegevens van bezoekers.
 * POST = één erbij tellen, GET = stand opvragen. Antwoord: {"count": 12}
 */
declare(strict_types=1);
require __DIR__ . '/../../inc/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if ($method === 'POST') {
    // Alleen vanaf deze site zelf (de knop op de scanpagina).
    $origin = (string) ($_SERVER['HTTP_ORIGIN'] ?? '');
    $host   = (string) ($_SERVER['HTTP_HOST'] ?? '');
    $sameOrigin = $origin === '' || parse_url($origin, PHP_URL_HOST) === parse_url('//' . $host, PHP_URL_HOST);
    if (!$sameOrigin || ($_SERVER['HTTP_X_SCAN_TELLER'] ?? '') !== '1') {
        http_response_code(403);
        echo json_encode(['error' => 'niet toegestaan']);
        exit;
    }
    db()->exec("INSERT INTO settings(key, value) VALUES('" . LA_COUNTER_KEY . "', '1')
                ON CONFLICT(key) DO UPDATE SET value = CAST(value AS INTEGER) + 1");
} elseif ($method !== 'GET') {
    http_response_code(405);
    header('Allow: GET, POST');
    echo json_encode(['error' => 'methode niet toegestaan']);
    exit;
}

echo json_encode(['count' => la_count()]);
