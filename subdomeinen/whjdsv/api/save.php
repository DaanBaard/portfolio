<?php
// Slaat alle inhoud in één keer op (aangeroepen vanuit admin.php).
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/content.php';
require_login_api();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['ok' => false, 'error' => 'Alleen POST'], 405);

$in = json_decode((string)file_get_contents('php://input'), true);
if (!is_array($in) || !isset($in['site'])) json_out(['ok' => false, 'error' => 'Ongeldige gegevens'], 400);

$clean = sanitize_content($in);
if (!save_content($clean)) json_out(['ok' => false, 'error' => 'Opslaan mislukt: is de map data/ schrijfbaar?'], 500);
json_out(['ok' => true, 'content' => $clean]);
