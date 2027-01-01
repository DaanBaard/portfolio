<?php
/**
 * Eenmalig installatiescript: maakt het eerste (en enige) account aan.
 * Werkt alleen zolang de users-tabel leeg is — daarna sluit dit script
 * zichzelf automatisch af, dus je kunt het gewoon op de server laten staan.
 */
require __DIR__ . '/includes/db.php';

$existing = (int) db()->query('SELECT COUNT(*) FROM users')->fetchColumn();
$error = '';

if ($existing > 0) {
    http_response_code(403);
    ?>
    <!doctype html>
    <html lang="nl"><head><meta charset="utf-8"><title>Loof — installatie</title>
    <link rel="stylesheet" href="<?= asset('assets/style.css') ?>">
    <link rel="icon" href="assets/icons/favicon.ico" sizes="any"></head>
    <body class="auth-page">
      <main class="auth-card">
        <h1 class="brand">Loof</h1>
        <p>Er bestaat al een account. De installatie is al voltooid.</p>
        <p><a href="login.php">Ga naar inloggen &rarr;</a></p>
      </main>
    </body></html>
    <?php
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $password2 = (string)($_POST['password2'] ?? '');

    if (mb_strlen($username) < 3) {
        $error = 'Gebruikersnaam moet minstens 3 tekens zijn.';
    } elseif (mb_strlen($password) < 10) {
        $error = 'Wachtwoord moet minstens 10 tekens zijn.';
    } elseif ($password !== $password2) {
        $error = 'Wachtwoorden komen niet overeen.';
    } else {
        $hash = password_hash($password, PASSWORD_BCRYPT);
        $stmt = db()->prepare('INSERT INTO users (username, password_hash) VALUES (?, ?)');
        $stmt->execute([$username, $hash]);
        header('Location: login.php?created=1');
        exit;
    }
}
?>
<!doctype html>
<html lang="nl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Loof — installatie</title>
<link rel="stylesheet" href="<?= asset('assets/style.css') ?>">
<link rel="manifest" href="manifest.json">
<link rel="icon" href="assets/icons/favicon.ico" sizes="any">
<link rel="icon" href="assets/icons/icon-192.png" type="image/png">
<link rel="apple-touch-icon" href="assets/icons/apple-touch-icon.png">
<meta name="theme-color" content="#4B6146">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="Loof">
</head>
<body class="auth-page">
  <main class="auth-card">
    <h1 class="brand"><svg class="leaf" viewBox="0 0 24 24" aria-hidden="true"><path d="M20 4c-8 0-16 4-16 13 0 1.5.3 2.6.8 3.4C9 15 14 10 19 7c-4 4-8 9-10.6 12.6.8.3 1.7.4 2.6.4C20 20 20 8 20 4z"/></svg>Loof</h1>
    <p class="auth-sub">Welkom. Maak je account aan om te beginnen.</p>
    <?php if ($error): ?><p class="auth-error"><?= e($error) ?></p><?php endif; ?>
    <form method="post" class="auth-form">
      <label>Gebruikersnaam
        <input type="text" name="username" required minlength="3" maxlength="50" autofocus>
      </label>
      <label>Wachtwoord
        <input type="password" name="password" required minlength="10">
      </label>
      <label>Herhaal wachtwoord
        <input type="password" name="password2" required minlength="10">
      </label>
      <button type="submit">Account aanmaken</button>
    </form>
  </main>
</body>
</html>
