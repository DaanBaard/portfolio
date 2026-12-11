<?php
declare(strict_types=1);
require __DIR__ . '/../inc/admin.php';
require_login();

$fields = [
    'header_name'      => ['Naam linksboven', 80, false],
    'header_sub'       => ['Tekst naast de naam', 80, false],
    'hero_title'       => ['Grote kop (elke regel een nieuwe regel; een punt aan het eind wordt rood)', 120, true],
    'hero_text'        => ['Introtekst onder de kop', 600, true],
    'footer_text'      => ['Tekst in de voet', 300, true],
    'footer_links'     => ['Links in de voet (één per regel: tekst | https://adres)', 1000, true],
    'site_title'       => ['Titel in het browsertabblad', 120, false],
    'meta_description' => ['Omschrijving voor Google (meta description)', 300, true],
];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();

    if (($_POST['do'] ?? '') === 'password') {
        $current = (string) ($_POST['current'] ?? '');
        $pw1 = (string) ($_POST['password'] ?? '');
        $pw2 = (string) ($_POST['password2'] ?? '');
        if (!password_verify($current, setting('admin_hash'))) {
            $errors[] = 'Je huidige wachtwoord klopt niet.';
        } elseif (mb_strlen($pw1) < 10) {
            $errors[] = 'Kies een nieuw wachtwoord van minstens 10 tekens.';
        } elseif ($pw1 !== $pw2) {
            $errors[] = 'De twee nieuwe wachtwoorden zijn niet gelijk.';
        } else {
            save_setting('admin_hash', password_hash($pw1, PASSWORD_DEFAULT));
            settings(true);
            login_now(); // nieuwe sessie; oude sessies op andere apparaten vervallen
            flash('Wachtwoord gewijzigd. Andere apparaten zijn uitgelogd.');
            redirect('instellingen.php');
        }
    } else {
        foreach ($fields as $key => [$label, $max]) {
            save_setting($key, post_str($key, $max));
        }
        save_setting('show_admin_link', (string) post_bool('show_admin_link'));
        settings(true);
        flash('Teksten opgeslagen.');
        redirect('instellingen.php');
    }
}

admin_head('Teksten & wachtwoord');
foreach ($errors as $err): ?>
  <p class="flash flash-error" role="alert"><?= e($err) ?></p>
<?php endforeach; ?>

<form class="panel form" method="post">
  <?= csrf_field() ?>
  <h2>Teksten van de site</h2>
  <?php foreach ($fields as $key => [$label, $max, $multi]): ?>
    <label><?= e($label) ?>
      <?php if ($multi): ?>
        <textarea name="<?= e($key) ?>" rows="<?= $key === 'footer_links' ? 4 : 3 ?>" maxlength="<?= $max ?>"><?= e(setting($key)) ?></textarea>
      <?php else: ?>
        <input name="<?= e($key) ?>" value="<?= e(setting($key)) ?>" maxlength="<?= $max ?>">
      <?php endif; ?>
    </label>
  <?php endforeach; ?>
  <label class="check"><input type="checkbox" name="show_admin_link"<?= setting('show_admin_link', '1') === '1' ? ' checked' : '' ?>> Knop "Beheer" tonen op de site
    <span class="hint">Uit = het beheer werkt nog steeds via /beheer/, maar bezoekers zien de knop niet.</span></label>
  <div class="actions"><button class="btn btn-primary" type="submit">Teksten opslaan</button></div>
</form>

<form class="panel form narrow" method="post">
  <?= csrf_field() ?>
  <input type="hidden" name="do" value="password">
  <h2>Wachtwoord wijzigen</h2>
  <label>Huidig wachtwoord <input type="password" name="current" required autocomplete="current-password"></label>
  <label>Nieuw wachtwoord (minstens 10 tekens) <input type="password" name="password" required minlength="10" autocomplete="new-password"></label>
  <label>Nieuw wachtwoord, nog een keer <input type="password" name="password2" required minlength="10" autocomplete="new-password"></label>
  <div class="actions"><button class="btn btn-primary" type="submit">Wachtwoord wijzigen</button></div>
</form>
<?php
admin_foot();
