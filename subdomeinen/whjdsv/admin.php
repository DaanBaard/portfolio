<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/content.php';

ensure_dirs();
start_session();
header('X-Robots-Tag: noindex');
header('Cache-Control: no-store');
header('X-Frame-Options: DENY');

$error = '';
$noPassword = ADMIN_PASSWORD_HASH === '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'logout') {
        if (hash_equals(csrf_token(), (string)($_POST['csrf'] ?? ''))) {
            $_SESSION = [];
            session_destroy();
        }
        header('Location: admin.php');
        exit;
    }
    if ($action === 'setup' && $noPassword) {
        $pw = (string)($_POST['password'] ?? '');
        if (!hash_equals(csrf_token(), (string)($_POST['csrf'] ?? ''))) {
            $error = 'Sessie verlopen, probeer het opnieuw.';
        } elseif ($problem = password_problem($pw, (string)($_POST['password2'] ?? ''))) {
            $error = $problem;
        } elseif (!store_password($pw, true)) {
            $error = 'Opslaan mislukt. Is er intussen al een wachtwoord ingesteld, of is de map data/ niet schrijfbaar?';
        } else {
            session_regenerate_id(true);
            $_SESSION['admin'] = true;
            header('Location: admin.php');
            exit;
        }
    }
    if ($action === 'login' && !$noPassword) {
        $wait = login_throttle_check();
        if ($wait > 0) {
            $error = 'Te veel pogingen. Probeer het over ' . ceil($wait / 60) . ' minuten opnieuw.';
        } elseif (password_verify((string)($_POST['password'] ?? ''), ADMIN_PASSWORD_HASH)) {
            login_throttle_register(true);
            session_regenerate_id(true);
            $_SESSION['admin'] = true;
            header('Location: admin.php');
            exit;
        } else {
            login_throttle_register(false);
            usleep(400000);
            $error = 'Onjuist wachtwoord.';
        }
    }
}

$loggedIn = is_logged_in();
$v = @filemtime(__DIR__ . '/assets/admin.js') ?: 1;
?><!DOCTYPE html>
<html lang="nl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Beheer · whjdsv.nl</title>
<link rel="icon" href="assets/img/favicon.svg" type="image/svg+xml">
<link rel="stylesheet" href="assets/admin.css?v=<?= $v ?>">
</head>
<body>
<?php if (!$loggedIn): ?>
  <main class="login">
    <h1>Beheer</h1>
    <?php if ($noPassword): ?>
      <p>Welkom! Er is nog geen wachtwoord. Kies er hier een; daarna log je er voortaan mee in.</p>
      <?php if ($error): ?><p class="msg msg-err"><?= e($error) ?></p><?php endif; ?>
      <form method="post">
        <input type="hidden" name="action" value="setup">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <label>Nieuw wachtwoord (minstens 10 tekens)<input type="password" name="password" autocomplete="new-password" minlength="10" required autofocus></label>
        <label>Nog een keer<input type="password" name="password2" autocomplete="new-password" minlength="10" required></label>
        <button class="btn btn-primary">Wachtwoord opslaan</button>
      </form>
    <?php else: ?>
      <?php if ($error): ?><p class="msg msg-err"><?= e($error) ?></p><?php endif; ?>
      <form method="post">
        <input type="hidden" name="action" value="login">
        <label>Wachtwoord<input type="password" name="password" autocomplete="current-password" required autofocus></label>
        <button class="btn btn-primary">Inloggen</button>
      </form>
    <?php endif; ?>
    <p class="small"><a href="./">← Naar de site</a></p>
  </main>
<?php else: ?>
  <header class="bar">
    <strong>Beheer whjdsv.nl</strong>
    <nav class="tabs" id="tabs"></nav>
    <span class="bar-right">
      <a href="./" target="_blank" rel="noopener">Bekijk site ↗</a>
      <form method="post" class="inline"><input type="hidden" name="action" value="logout"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><button class="linkbtn">Uitloggen</button></form>
    </span>
  </header>
  <main class="admin" id="app" aria-live="polite"></main>
  <div class="savebar" id="savebar">
    <span id="status">Alles is opgeslagen.</span>
    <button class="btn btn-primary" id="save" disabled>Opslaan</button>
  </div>
  <script>
    window.WHJDSV = {
      csrf: <?= json_encode(csrf_token()) ?>,
      content: <?= json_encode(load_content(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?>,
      oldHost: <?= json_encode(OLD_SITE_HOST) ?>,
      maxUpload: <?= (int)MAX_UPLOAD_BYTES ?>
    };
  </script>
  <script src="assets/admin.js?v=<?= $v ?>"></script>
<?php endif; ?>
</body>
</html>
