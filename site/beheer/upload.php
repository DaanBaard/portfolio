<?php
/** Afbeelding uploaden vanuit de editor. Antwoord: JSON {url} of {error}. */
declare(strict_types=1);
require __DIR__ . '/../inc/admin.php';

header('Content-Type: application/json; charset=utf-8');

function json_out(array $data, int $code = 200): never
{
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

if (setting('admin_hash') === '' || !is_logged_in()) {
    json_out(['error' => 'Je bent niet (meer) ingelogd. Sla je tekst ergens op en log opnieuw in.'], 401);
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !hash_equals(csrf_token(), (string) ($_POST['csrf'] ?? ''))) {
    json_out(['error' => 'Verlopen formulier. Ververs de pagina.'], 400);
}
try {
    $name = handle_image_upload('image');
} catch (RuntimeException $ex) {
    json_out(['error' => $ex->getMessage()], 422);
}
if ($name === '') {
    json_out(['error' => 'Geen afbeelding ontvangen.'], 422);
}
json_out(['url' => site_path() . 'uploads/' . $name]);
