<?php
/**
 * Stuurt een back-up van alle notities als Word-document naar het
 * geconfigureerde e-mailadres. Bedoeld om automatisch te draaien via een
 * cronjob — hoe vaak hangt af van 'backup' => 'frequency' in config.php
 * ('monthly' = 1x per maand op de 1e, 'daily' = 1x per dag).
 *
 * Twee manieren om dit te laten draaien:
 *
 * 1) Als een echte cronjob (aanbevolen), via cPanel > Cron Jobs:
 *      php /home/jouwaccount/public_html/pad/naar/loof/cron/backup.php
 *
 * 2) Als je hosting alleen "bezoek deze URL op een schema" ondersteunt:
 *      https://jouwsite.nl/cron/backup.php?token=JOUW_GEHEIME_TOKEN
 *    (de token staat in config.php, onder 'backup' => 'cron_token')
 *
 * Handmatig testen kan met --force (CLI) of ?force=1 (URL), dat negeert de
 * schema- en "al verstuurd"-controles.
 */
require __DIR__ . '/../includes/db.php';
require __DIR__ . '/../includes/backup.php';

$isCli = (PHP_SAPI === 'cli');
$force = $isCli ? in_array('--force', $argv ?? [], true) : isset($_GET['force']);

if (!$isCli) {
    header('Content-Type: text/plain; charset=utf-8');
    $token = $_GET['token'] ?? '';
    $expected = $config['backup']['cron_token'] ?? '';
    if ($expected === '' || $expected === 'verander-dit-in-iets-geheims' || !hash_equals($expected, $token)) {
        http_response_code(403);
        exit("Toegang geweigerd. Stel een eigen 'cron_token' in via config.php.\n");
    }
}

if (empty($config['backup']['enabled'])) {
    exit("Back-up is uitgeschakeld in config.php ('backup' => 'enabled' => false).\n");
}

$frequency = $config['backup']['frequency'] ?? 'monthly';
if (!in_array($frequency, ['daily', 'monthly'], true)) {
    $frequency = 'monthly';
}

if ($frequency === 'monthly' && !$force && date('j') !== '1') {
    exit("Frequentie staat op 'monthly' en vandaag is niet de 1e van de maand; er wordt niets verstuurd.\n"
        . "Gebruik --force (CLI) of ?force=1 (URL) om nu handmatig te testen.\n");
}

// Bij 'daily' wordt per dag bijgehouden of de back-up al is verstuurd, bij
// 'monthly' per maand — zo kan de cronjob gerust vaker draaien dan nodig
// zonder dat je dubbele mails krijgt.
$stateFile = __DIR__ . '/../storage/last_backup.txt';
$thisPeriod = $frequency === 'daily' ? date('Y-m-d') : date('Y-m');
if (!$force && is_file($stateFile) && trim((string) file_get_contents($stateFile)) === $thisPeriod) {
    $label = $frequency === 'daily' ? "vandaag ($thisPeriod)" : "deze maand ($thisPeriod)";
    exit("De back-up voor $label is al verstuurd. Gebruik --force / ?force=1 om toch opnieuw te sturen.\n");
}

try {
    $docxPath = generate_notes_backup_docx();
    send_backup_email($docxPath, $config, $frequency);
    @unlink($docxPath);
    file_put_contents($stateFile, $thisPeriod);
    echo "Back-up verstuurd naar " . $config['backup']['to_email'] . ".\n";
} catch (Throwable $e) {
    error_log('Loof back-up mislukt: ' . $e->getMessage());
    http_response_code(500);
    echo "Back-up mislukt: " . $e->getMessage() . "\n";
    exit(1);
}
