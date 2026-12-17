<?php
// Kopieert alle afbeeldingen die nog naar de oude WordPress-site verwijzen naar uploads/
// en past de inhoud aan. Doe dit vóórdat WordPress wordt verwijderd.
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/content.php';
require_once __DIR__ . '/../includes/images.php';
require_login_api();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['ok' => false, 'error' => 'Alleen POST'], 405);
@set_time_limit(120);

$c = load_content();
$done = []; // url => nieuw pad (zelfde afbeelding maar één keer downloaden)
$fails = [];
$fix = function (string $img) use (&$done, &$fails): string {
    $host = strtolower((string)parse_url($img, PHP_URL_HOST));
    if ($host !== OLD_SITE_HOST && $host !== 'www.' . OLD_SITE_HOST) return $img;
    if (isset($done[$img])) return $done[$img];
    $r = fetch_old_image($img);
    if ($r['ok']) return $done[$img] = $r['path'];
    $fails[] = $img;
    return $img;
};
foreach ($c['slides'] as &$x) $x['img'] = $fix($x['img']);
unset($x);
foreach ($c['shirts'] as &$x) $x['img'] = $fix($x['img']);
unset($x);
foreach ($c['about']['images'] as &$x) $x['img'] = $fix($x['img']);
unset($x);

if ($done && !save_content($c)) json_out(['ok' => false, 'error' => 'Opslaan mislukt'], 500);
json_out(['ok' => true, 'copied' => count($done), 'failed' => array_values(array_unique($fails)), 'content' => $c]);
