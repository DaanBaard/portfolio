<?php
/**
 * Bezoekersteller (rechtsonder in de voet): telt een bezoek en geeft de nieuwe stand terug.
 * Bewaart alleen een getal in de tabel settings, geen IP-adressen of andere gegevens van bezoekers.
 * assets/teller.js roept dit één keer per dag per browser aan. Antwoord: {"count": 12}
 */
declare(strict_types=1);
require __DIR__ . '/inc/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    echo json_encode(['error' => 'methode niet toegestaan']);
    exit;
}

// Alleen vanaf deze site zelf: een andere site kan deze header niet meesturen.
if (($_SERVER['HTTP_X_BEZOEK_TELLER'] ?? '') !== '1') {
    http_response_code(403);
    echo json_encode(['error' => 'niet toegestaan']);
    exit;
}

// Zoekmachines en andere bots die JavaScript uitvoeren, tellen niet mee.
$agent = (string) ($_SERVER['HTTP_USER_AGENT'] ?? '');
if ($agent !== '' && !preg_match('/bot|crawl|spider|slurp|preview|headless|lighthouse/i', $agent)) {
    count_visit();
}

echo json_encode(['count' => visitor_count()]);
