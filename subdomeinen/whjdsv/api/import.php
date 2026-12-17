<?php
// Zet een back-up (JSON van export.php) terug.
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/content.php';
require_login_api();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['ok' => false, 'error' => 'Alleen POST'], 405);

$f = $_FILES['file'] ?? null;
if (!$f || $f['error'] !== UPLOAD_ERR_OK) json_out(['ok' => false, 'error' => 'Geen bestand ontvangen'], 400);
$data = json_decode((string)file_get_contents($f['tmp_name']), true);
if (!is_array($data) || !isset($data['site'], $data['shirts'])) json_out(['ok' => false, 'error' => 'Dit is geen geldige back-up'], 400);

$clean = sanitize_content($data);
if (!save_content($clean)) json_out(['ok' => false, 'error' => 'Opslaan mislukt'], 500);
json_out(['ok' => true, 'content' => $clean]);
