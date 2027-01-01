<?php
require __DIR__ . '/includes/db.php';

if (current_user_id() !== null) {
    header('Location: index.php');
    exit;
}

$error = '';
$created = isset($_GET['created']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    $stmt = db()->prepare('SELECT * FROM users WHERE username = ?');
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if (!$user) {
        // Zelfde foutmelding als bij fout wachtwoord, om te voorkomen dat
        // iemand kan afleiden welke gebruikersnamen bestaan.
        $error = 'Onjuiste gebruikersnaam of wachtwoord.';
        password_verify($password, '$2y$10$invalidsaltinvalidsaltinvalidsal'); // timing-aanval afvlakken
    } elseif (is_locked($user)) {
        $error = 'Te veel mislukte pogingen. Probeer het over enkele minuten opnieuw.';
    } elseif (!password_verify($password, $user['password_hash'])) {
        register_failed_login((int)$user['id'], (int)$user['failed_attempts'] + 1);
        $error = 'Onjuiste gebruikersnaam of wachtwoord.';
    } else {
        reset_failed_login((int)$user['id']);
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int)$user['id'];
        $_SESSION['username'] = $user['username'];
        header('Location: index.php');
        exit;
    }
}
?>
<!doctype html>
<html lang="nl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Loof — inloggen</title>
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
    <p class="auth-sub">Jouw notities, rustig bewaard.</p>
    <?php if ($created): ?><p class="auth-ok">Account aangemaakt. Je kunt nu inloggen.</p><?php endif; ?>
    <?php if ($error): ?><p class="auth-error"><?= e($error) ?></p><?php endif; ?>
    <form method="post" class="auth-form">
      <label>Gebruikersnaam
        <input type="text" name="username" required autofocus>
      </label>
      <label>Wachtwoord
        <input type="password" name="password" required>
      </label>
      <button type="submit">Inloggen</button>
    </form>
  </main>
</body>
</html>
