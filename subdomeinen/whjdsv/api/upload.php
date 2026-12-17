<?php
// Afbeelding uploaden naar uploads/. Geeft het pad terug dat in de inhoud komt.
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/content.php';
require_once __DIR__ . '/../includes/images.php';
require_login_api();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['ok' => false, 'error' => 'Alleen POST'], 405);

$f = $_FILES['file'] ?? null;
if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
    json_out(['ok' => false, 'error' => 'Geen bestand ontvangen (te groot?)'], 400);
}
if ($f['size'] > MAX_UPLOAD_BYTES) json_out(['ok' => false, 'error' => 'Bestand is te groot'], 400);

$res = store_image_bytes((string)file_get_contents($f['tmp_name']), (string)($f['name'] ?? 'afbeelding'));
if (!$res['ok']) json_out($res, 400);
json_out($res);
