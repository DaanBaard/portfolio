<?php
declare(strict_types=1);
require __DIR__ . '/../inc/admin.php';

$error = '';

/* ---------- 1. Eerste keer: wachtwoord instellen met de installatiecode ---------- */
if (setting('admin_hash') === '') {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        check_csrf();
        $code = strtoupper(trim((string) ($_POST['code'] ?? '')));
        $pw1  = (string) ($_POST['password'] ?? '');
        $pw2  = (string) ($_POST['password2'] ?? '');
        if ($locked = login_locked_for()) {
            $error = 'Te veel pogingen. Probeer het over ' . ceil($locked / 60) . ' minuten opnieuw.';
        } elseif (!hash_equals(setting('setup_code'), $code)) {
            login_failed();
            $error = 'Die installatiecode klopt niet. Je vindt hem in data/INSTALLATIECODE.txt op je server.';
        } elseif (mb_strlen($pw1) < 10) {
            $error = 'Kies een wachtwoord van minstens 10 tekens.';
        } elseif ($pw1 !== $pw2) {
            $error = 'De twee wachtwoorden zijn niet gelijk.';
        } else {
            save_setting('admin_hash', password_hash($pw1, PASSWORD_DEFAULT));
            save_setting('setup_code', '');
            @unlink(DATA_DIR . '/INSTALLATIECODE.txt');
            settings(true);
            login_reset();
            login_now();
            flash('Wachtwoord ingesteld. Welkom in je beheer.');
            redirect('index.php');
        }
    }
    admin_head('Beheer instellen', false); ?>
    <form class="panel narrow" method="post" autocomplete="off">
      <?= csrf_field() ?>
      <p>Eerste keer hier. Stel je beheerwachtwoord in. De installatiecode staat in <code>data/INSTALLATIECODE.txt</code> op je server (open dat bestand via FTP of het bestandsbeheer van je hosting).</p>
      <?php if ($error): ?><p class="flash flash-error" role="alert"><?= e($error) ?></p><?php endif; ?>
      <label>Installatiecode <input name="code" required maxlength="20" autocapitalize="characters"></label>
      <label>Nieuw wachtwoord (minstens 10 tekens) <input type="password" name="password" required minlength="10" autocomplete="new-password"></label>
      <label>Nog een keer <input type="password" name="password2" required minlength="10" autocomplete="new-password"></label>
      <button class="btn btn-primary" type="submit">Wachtwoord instellen</button>
    </form>
    <?php admin_foot();
    exit;
}

/* ---------- 2. Inloggen ---------- */
if (!is_logged_in()) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        check_csrf();
        if ($locked = login_locked_for()) {
            $error = 'Te veel mislukte pogingen. Probeer het over ' . ceil($locked / 60) . ' minuten opnieuw.';
        } elseif (password_verify((string) ($_POST['password'] ?? ''), setting('admin_hash'))) {
            if (password_needs_rehash(setting('admin_hash'), PASSWORD_DEFAULT)) {
                save_setting('admin_hash', password_hash((string) $_POST['password'], PASSWORD_DEFAULT));
                settings(true);
            }
            login_reset();
            login_now();
            redirect('index.php');
        } else {
            login_failed();
            usleep(400000);
            $error = 'Dat wachtwoord klopt niet.';
        }
    }
    admin_head('Inloggen', false); ?>
    <form class="panel narrow" method="post">
      <?= csrf_field() ?>
      <?php if ($error): ?><p class="flash flash-error" role="alert"><?= e($error) ?></p><?php endif; ?>
      <label>Wachtwoord <input type="password" name="password" required autofocus autocomplete="current-password"></label>
      <button class="btn btn-primary" type="submit">Inloggen</button>
      <p class="hint">Wachtwoord kwijt? Zie de LEESMIJ bij de site.</p>
    </form>
    <?php admin_foot();
    exit;
}

/* ---------- 3. Overzicht ---------- */
$all = sections(false);
admin_head('Inhoud');
?>
<p class="lead">Afdelingen en items staan hier in de volgorde van de site. Met ↑ en ↓ verschuif je ze. Klik bij Zichtbaar op ja/nee om iets te verbergen of te tonen; verborgen items staan doorgestreept.</p>
<p><a class="btn btn-primary" href="sectie.php">+ Nieuwe afdeling</a></p>

<?php if (!$all): ?>
  <p class="panel">Nog geen afdelingen. Maak er een aan met de knop hierboven.</p>
<?php endif; ?>

<?php foreach ($all as $i => $s): $items = items_for((int) $s['id'], false); ?>
<section class="panel">
  <div class="panel-head">
    <h2><span class="num"><?= sprintf('%02d', $i + 1) ?></span> <?= e($s['title']) ?>
      <?php if (!$s['visible']): ?><span class="badge">verborgen</span><?php endif; ?></h2>
    <div class="actions">
      <?= move_buttons('section', (int) $s['id'], $i === 0, $i === count($all) - 1) ?>
      <a class="btn" href="sectie.php?id=<?= (int) $s['id'] ?>">Bewerken</a>
      <?php if ($s['layout'] === 'blog'): ?>
        <a class="btn btn-primary" href="artikel.php">+ Artikel</a>
      <?php else: ?>
        <a class="btn btn-primary" href="item.php?sectie=<?= (int) $s['id'] ?>">+ Item</a>
      <?php endif; ?>
    </div>
  </div>
  <p class="meta-line"><?= e(LAYOUTS[$s['layout']] ?? $s['layout']) ?> · #<?= e($s['slug']) ?><?php if ($s['layout'] !== 'blog'): ?> · <?= count($items) ?> item<?= count($items) === 1 ? '' : 's' ?><?php endif; ?></p>

  <?php if ($s['layout'] === 'blog'):
      $nPub = (int) db()->query("SELECT COUNT(*) FROM posts WHERE status = 'gepubliceerd'")->fetchColumn();
      $nDraft = (int) db()->query("SELECT COUNT(*) FROM posts WHERE status = 'concept'")->fetchColumn(); ?>
    <p class="hint">Deze afdeling toont automatisch de laatste <?= BLOG_HOME_COUNT ?> artikelen. <?= $nPub ?> gepubliceerd, <?= $nDraft ?> concept<?= $nDraft === 1 ? '' : 'en' ?>. <a href="blog.php">Naar de artikelen →</a></p>
  <?php elseif ($items): ?>
  <table class="list">
    <thead><tr><th>Titel</th><th>Link</th><th>Zichtbaar</th><th><span class="sr">Acties</span></th></tr></thead>
    <tbody>
    <?php foreach ($items as $j => $it): ?>
      <tr<?= $it['visible'] ? '' : ' class="is-hidden"' ?>>
        <td><a href="item.php?id=<?= (int) $it['id'] ?>"><b><?= e($it['title']) ?></b></a><?= $it['image'] ? ' <span class="badge">afbeelding</span>' : '' ?></td>
        <td class="mono"><?= e(url_host(safe_url($it['url'])) ?: '—') ?></td>
        <td>
          <form method="post" action="actie.php"><?= csrf_field() ?>
            <input type="hidden" name="do" value="toggle"><input type="hidden" name="type" value="item"><input type="hidden" name="id" value="<?= (int) $it['id'] ?>">
            <button class="btn btn-small" type="submit" aria-label="<?= $it['visible'] ? 'Verbergen' : 'Tonen' ?>: <?= e($it['title']) ?>"><?= $it['visible'] ? 'ja' : 'nee' ?></button>
          </form>
        </td>
        <td class="cell-actions"><div class="actions"><?= move_buttons('item', (int) $it['id'], $j === 0, $j === count($items) - 1) ?><a class="btn btn-small" href="item.php?id=<?= (int) $it['id'] ?>">Bewerken</a></div></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?php else: ?>
    <p class="hint">Nog geen items in deze afdeling.</p>
  <?php endif; ?>
</section>
<?php endforeach; ?>

<?php
admin_foot();

function move_buttons(string $type, int $id, bool $first, bool $last): string
{
    $out = '';
    foreach (['up' => '↑', 'down' => '↓'] as $dir => $label) {
        $disabled = ($dir === 'up' && $first) || ($dir === 'down' && $last);
        $out .= '<form method="post" action="actie.php">' . csrf_field()
            . '<input type="hidden" name="do" value="move"><input type="hidden" name="type" value="' . $type . '">'
            . '<input type="hidden" name="id" value="' . $id . '"><input type="hidden" name="dir" value="' . $dir . '">'
            . '<button class="btn btn-small" type="submit"' . ($disabled ? ' disabled' : '')
            . ' aria-label="' . ($dir === 'up' ? 'Omhoog' : 'Omlaag') . '">' . $label . '</button></form>';
    }
    return $out;
}
