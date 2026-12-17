<?php
// Wachtwoord wijzigen vanuit het beheer (huidig wachtwoord vereist).
require_once __DIR__ . '/../includes/auth.php';
require_login_api();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['ok' => false, 'error' => 'Alleen POST'], 405);

$in = json_decode((string)file_get_contents('php://input'), true) ?: [];
$current = (string)($in['current'] ?? '');
$new = (string)($in['new'] ?? '');

if (login_throttle_check() > 0) json_out(['ok' => false, 'error' => 'Te veel pogingen. Probeer het later opnieuw.'], 429);
if (!password_verify($current, ADMIN_PASSWORD_HASH)) {
    login_throttle_register(false);
    json_out(['ok' => false, 'error' => 'Je huidige wachtwoord klopt niet.'], 400);
}
if ($problem = password_problem($new, (string)($in['repeat'] ?? ''))) json_out(['ok' => false, 'error' => $problem], 400);
if (!store_password($new, false)) json_out(['ok' => false, 'error' => 'Opslaan mislukt: is de map data/ schrijfbaar?'], 500);
json_out(['ok' => true]);
