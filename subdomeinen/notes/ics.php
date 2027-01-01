<?php
/**
 * Levert een notitie als downloadbaar .ics-bestand (agenda-afspraak).
 */
require __DIR__ . '/includes/db.php';
require __DIR__ . '/includes/ics.php';
require_login();

$userId = current_user_id();
$id = (int) ($_GET['id'] ?? 0);
$date = (string) ($_GET['date'] ?? '');
$time = (string) ($_GET['time'] ?? '09:00');
$duration = (string) ($_GET['duration'] ?? '60');

$stmt = db()->prepare('SELECT * FROM notes WHERE id = ? AND user_id = ?');
$stmt->execute([$id, $userId]);
$note = $stmt->fetch();

if (!$note) {
    http_response_code(404);
    exit('Notitie niet gevonden.');
}

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
    http_response_code(400);
    exit('Ongeldige datum. Gebruik het formaat JJJJ-MM-DD.');
}
if (!preg_match('/^\d{2}:\d{2}$/', $time)) {
    $time = '09:00';
}
if (!in_array($duration, ['30', '60', '120', 'allday'], true)) {
    $duration = '60';
}

$ics = build_ics_for_note($note, $date, $time, $duration);
$filename = 'notitie-' . $id . '.ics';

header('Content-Type: text/calendar; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Content-Length: ' . strlen($ics));
echo $ics;
