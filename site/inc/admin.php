<?php
/**
 * Beheer: sessie, inloggen, CSRF, formulierhulpjes en de beheeropmaak.
 */
declare(strict_types=1);
require __DIR__ . '/bootstrap.php';

const LOGIN_MAX_ATTEMPTS = 5;
const LOGIN_LOCK_SECONDS = 900;      // 15 minuten
const SESSION_IDLE_SECONDS = 7200;   // 2 uur zonder activiteit = uitgelogd

header("Content-Security-Policy: default-src 'self'; img-src 'self' data: blob: https:; style-src 'self'; script-src 'self'; frame-ancestors 'none'; form-action 'self'; base-uri 'none'");
header('Cache-Control: no-store');

start_session();
reset_password_if_requested();

/**
 * Wachtwoord kwijt? Zet via FTP een (leeg) bestand data/RESET-WACHTWOORD.txt neer.
 * Bij het volgende bezoek aan /beheer/ wordt het wachtwoord gewist en komt er een
 * nieuwe installatiecode in data/INSTALLATIECODE.txt. De inhoud van de site blijft staan.
 */
function reset_password_if_requested(): void
{
    $flag = DATA_DIR . '/RESET-WACHTWOORD.txt';
    if (!is_file($flag)) {
        return;
    }
    $code = strtoupper(bin2hex(random_bytes(4)));
    save_setting('admin_hash', '');
    save_setting('setup_code', $code);
    @file_put_contents(DATA_DIR . '/INSTALLATIECODE.txt', "Installatiecode voor het beheer: {$code}\n\nVul deze code in op /beheer/ samen met je nieuwe wachtwoord.\n");
    @unlink($flag);
    db()->exec('DELETE FROM login_attempts');
    settings(true);
    $_SESSION = [];
}

function start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    $path = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/beheer/x')), '/') . '/';
    session_name('portfolio_beheer');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => $path,
        'secure'   => $https,
        'httponly' => true,
        'samesite' => 'Strict',
    ]);
    ini_set('session.use_strict_mode', '1');
    session_start();

    if (!empty($_SESSION['auth']) && (time() - (int) ($_SESSION['seen'] ?? 0)) > SESSION_IDLE_SECONDS) {
        $_SESSION = [];
        session_regenerate_id(true);
        flash('Je was een tijdje weg, dus je bent uitgelogd.');
    }
    $_SESSION['seen'] = time();
}

function is_logged_in(): bool
{
    return !empty($_SESSION['auth']) && hash_equals((string) $_SESSION['auth'], admin_fingerprint());
}

/** Koppelt de sessie aan het huidige wachtwoord: na een wachtwoordwissel zijn oude sessies ongeldig. */
function admin_fingerprint(): string
{
    return hash('sha256', 'portfolio|' . setting('admin_hash'));
}

function require_login(): void
{
    if (setting('admin_hash') === '' || !is_logged_in()) {
        redirect('index.php');
    }
}

function login_now(): void
{
    session_regenerate_id(true);
    $_SESSION['auth'] = admin_fingerprint();
    $_SESSION['seen'] = time();
}

function redirect(string $to): never
{
    header('Location: ' . $to, true, 303);
    exit;
}

/* --------------------------------------------------------- inlogpogingen */

function client_ip(): string
{
    return (string) ($_SERVER['REMOTE_ADDR'] ?? 'onbekend');
}

function login_locked_for(): int
{
    $st = db()->prepare('SELECT attempts, last_at FROM login_attempts WHERE ip = ?');
    $st->execute([client_ip()]);
    $r = $st->fetch();
    if (!$r || (int) $r['attempts'] < LOGIN_MAX_ATTEMPTS) {
        return 0;
    }
    $left = (int) $r['last_at'] + LOGIN_LOCK_SECONDS - time();
    return max(0, $left);
}

function login_failed(): void
{
    db()->prepare('INSERT INTO login_attempts(ip, attempts, last_at) VALUES(?, 1, ?)
        ON CONFLICT(ip) DO UPDATE SET attempts = CASE WHEN ? - last_at > ? THEN 1 ELSE attempts + 1 END, last_at = ?')
        ->execute([client_ip(), time(), time(), LOGIN_LOCK_SECONDS, time()]);
}

function login_reset(): void
{
    db()->prepare('DELETE FROM login_attempts WHERE ip = ?')->execute([client_ip()]);
}

/* ------------------------------------------------------------------ CSRF */

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function check_csrf(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !hash_equals(csrf_token(), (string) ($_POST['csrf'] ?? ''))) {
        http_response_code(400);
        exit('Dit formulier is verlopen. Ga terug, ververs de pagina en probeer het opnieuw.');
    }
}

/* ----------------------------------------------------------------- flash */

function flash(string $msg, string $kind = 'ok'): void
{
    $_SESSION['flash'][] = [$kind, $msg];
}

function take_flashes(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

/* -------------------------------------------------------------- invoer */

function post_str(string $key, int $max = 2000): string
{
    $v = trim((string) ($_POST[$key] ?? ''));
    $v = str_replace("\r\n", "\n", $v);
    return mb_substr($v, 0, $max);
}

function post_bool(string $key): int
{
    return isset($_POST[$key]) ? 1 : 0;
}

/* ---------------------------------------------------------- afbeeldingen */

/**
 * Verwerkt een upload uit $_FILES[$field]. Geeft de nieuwe bestandsnaam terug,
 * '' als er niets is geüpload, of gooit een RuntimeException met een leesbare fout.
 */
function handle_image_upload(string $field): string
{
    $f = $_FILES[$field] ?? null;
    if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return '';
    }
    if ($f['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException(match ($f['error']) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'De afbeelding is te groot voor de server.',
            UPLOAD_ERR_PARTIAL => 'De upload is halverwege afgebroken. Probeer het nog eens.',
            default => 'Uploaden mislukt (foutcode ' . (int) $f['error'] . ').',
        });
    }
    if (!is_uploaded_file($f['tmp_name'])) {
        throw new RuntimeException('Ongeldige upload.');
    }
    if ($f['size'] > MAX_UPLOAD_BYTES) {
        throw new RuntimeException('De afbeelding is groter dan 5 MB. Verklein hem eerst.');
    }
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']) ?: '';
    if (!isset($allowed[$mime]) || @getimagesize($f['tmp_name']) === false) {
        throw new RuntimeException('Alleen JPG, PNG, WebP of GIF zijn toegestaan.');
    }
    if (!is_dir(UPLOAD_DIR) && !@mkdir(UPLOAD_DIR, 0755, true)) {
        throw new RuntimeException('De map /uploads ontbreekt en kan niet worden aangemaakt.');
    }
    $name = date('Ymd') . '-' . bin2hex(random_bytes(8)) . '.' . $allowed[$mime];
    if (!move_uploaded_file($f['tmp_name'], UPLOAD_DIR . '/' . $name)) {
        throw new RuntimeException('Kan de afbeelding niet opslaan. Is /uploads schrijfbaar?');
    }
    @chmod(UPLOAD_DIR . '/' . $name, 0644);
    return $name;
}

function delete_image(string $name): void
{
    if ($name !== '' && preg_match('/^[A-Za-z0-9._-]+$/', $name)) {
        $path = UPLOAD_DIR . '/' . $name;
        if (is_file($path)) {
            @unlink($path);
        }
    }
}

/* -------------------------------------------------------------- opmaak */

function admin_head(string $title, bool $nav = true, string $extraHead = ''): void
{
    $flashes = take_flashes();
    ?><!doctype html>
<html lang="nl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= e($title) ?> — Beheer</title>
<link rel="icon" href="../favicon.ico" sizes="any">
<link rel="icon" href="../assets/favicon.svg" type="image/svg+xml">
<link rel="stylesheet" href="../assets/style.css?v=6">
<link rel="stylesheet" href="../assets/admin.css?v=5">
<script src="../assets/admin.js?v=4" defer></script>
<?= $extraHead ?>
</head>
<body class="admin">
<div class="page">
<header class="top">
  <span class="top-name"><a href="index.php">Beheer</a></span>
  <span class="top-sub"><?= e(setting('header_name', 'Portfolio')) ?></span>
  <?php if ($nav && is_logged_in()): ?>
  <nav class="top-nav" aria-label="Beheer">
    <a href="index.php">Inhoud</a>
    <a href="blog.php">Blog</a>
    <a href="sectie.php">+ Afdeling</a>
    <a href="instellingen.php">Teksten &amp; wachtwoord</a>
    <a href="../" target="_blank" rel="noopener">Bekijk site ↗</a>
  </nav>
  <form class="top-admin-form" method="post" action="uitloggen.php"><?= csrf_field() ?><button class="top-admin" type="submit">Uitloggen</button></form>
  <?php endif; ?>
</header>
<main class="admin-main">
<h1 class="admin-title"><?= e($title) ?></h1>
<?php foreach ($flashes as [$kind, $msg]): ?>
  <p class="flash flash-<?= e($kind) ?>" role="status"><?= e($msg) ?></p>
<?php endforeach;
}

function admin_foot(): void
{
    ?>
</main>
<footer class="foot"><span class="foot-text"><?= e(APP_VERSION) ?></span></footer>
</div>
</body>
</html>
<?php
}
