<?php
/**
 * Levert een geüploade bijlage, na controle dat deze van de ingelogde
 * gebruiker is. Bestanden staan buiten webtoegang (storage/uploads/.htaccess
 * blokkeert directe HTTP-verzoeken) en gaan altijd via dit script.
 */
require __DIR__ . '/includes/db.php';
require_login();

$userId = current_user_id();
$id = (int)($_GET['id'] ?? 0);

$stmt = db()->prepare('SELECT * FROM attachments WHERE id = ? AND user_id = ?');
$stmt->execute([$id, $userId]);
$att = $stmt->fetch();

if (!$att) {
    http_response_code(404);
    exit('Bijlage niet gevonden.');
}

$path = uploads_dir($userId) . '/' . $att['stored_name'];
if (!is_file($path)) {
    http_response_code(404);
    exit('Bestand ontbreekt op de server.');
}

$asDownload = isset($_GET['dl']) || !str_starts_with($att['mime_type'], 'image/');
$filename = safe_filename_for_header($att['original_name']);

header('Content-Type: ' . $att['mime_type']);
header('Content-Length: ' . filesize($path));
header('X-Content-Type-Options: nosniff');
header('Content-Disposition: ' . ($asDownload ? 'attachment' : 'inline') . '; filename="' . $filename . '"');
header('Cache-Control: private, max-age=86400');

readfile($path);
