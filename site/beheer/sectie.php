<?php
declare(strict_types=1);
require __DIR__ . '/../inc/admin.php';
require_login();

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$s = $id ? section($id) : null;
if ($id && !$s) {
    flash('Die afdeling bestaat niet (meer).', 'error');
    redirect('index.php');
}
$errors = [];
$v = $s ?? ['title' => '', 'slug' => '', 'intro' => '', 'link_url' => '', 'link_label' => '', 'layout' => 'lijst', 'red_number' => 0, 'visible' => 1];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();

    /* Verwijderen */
    if (($_POST['do'] ?? '') === 'delete' && $s) {
        if (!isset($_POST['confirm'])) {
            $errors[] = 'Vink "Ja, verwijder" aan om de afdeling echt te verwijderen.';
        } else {
            foreach (items_for((int) $s['id'], false) as $it) {
                delete_image($it['image']);
            }
            db()->prepare('DELETE FROM sections WHERE id = ?')->execute([$s['id']]);
            flash('Afdeling "' . $s['title'] . '" en haar items zijn verwijderd.');
            redirect('index.php');
        }
    } else {
        /* Opslaan */
        $v = [
            'title'      => post_str('title', 80),
            'slug'       => slugify(post_str('slug', 60) ?: post_str('title', 80)),
            'intro'      => post_str('intro', 600),
            'link_url'   => post_str('link_url', 500),
            'link_label' => post_str('link_label', 80),
            'layout'     => array_key_exists($_POST['layout'] ?? '', LAYOUTS) ? $_POST['layout'] : 'lijst',
            'red_number' => post_bool('red_number'),
            'visible'    => post_bool('visible'),
        ];
        if ($v['title'] === '') {
            $errors[] = 'Geef de afdeling een titel.';
        }
        if ($v['link_url'] !== '' && safe_url($v['link_url']) === '') {
            $errors[] = 'De link moet beginnen met https:// (of een pad op je eigen site zijn).';
        }
        $v['link_url'] = safe_url($v['link_url']);
        $st = db()->prepare('SELECT COUNT(*) FROM sections WHERE slug = ? AND id != ?');
        $st->execute([$v['slug'], $id]);
        if ((int) $st->fetchColumn() > 0) {
            $errors[] = 'Het ankeradres "#' . $v['slug'] . '" wordt al door een andere afdeling gebruikt. Kies een ander.';
        }

        if (!$errors) {
            if ($s) {
                db()->prepare('UPDATE sections SET title=?, slug=?, intro=?, link_url=?, link_label=?, layout=?, red_number=?, visible=? WHERE id=?')
                    ->execute([$v['title'], $v['slug'], $v['intro'], $v['link_url'], $v['link_label'], $v['layout'], $v['red_number'], $v['visible'], $id]);
                flash('Afdeling "' . $v['title'] . '" opgeslagen.');
            } else {
                db()->prepare('INSERT INTO sections(title, slug, intro, link_url, link_label, layout, red_number, visible, sort) VALUES(?,?,?,?,?,?,?,?,?)')
                    ->execute([$v['title'], $v['slug'], $v['intro'], $v['link_url'], $v['link_label'], $v['layout'], $v['red_number'], $v['visible'], next_sort('sections')]);
                flash('Afdeling "' . $v['title'] . '" toegevoegd. Voeg er nu items aan toe.');
            }
            redirect('index.php');
        }
    }
}

admin_head($s ? 'Afdeling bewerken' : 'Nieuwe afdeling');
foreach ($errors as $err): ?>
  <p class="flash flash-error" role="alert"><?= e($err) ?></p>
<?php endforeach; ?>

<form class="panel form" method="post">
  <?= csrf_field() ?>
  <input type="hidden" name="id" value="<?= (int) $id ?>">
  <label>Titel <input name="title" value="<?= e($v['title']) ?>" required maxlength="80" data-slug-source></label>
  <label>Ankeradres (voor links als /#games) <input name="slug" value="<?= e($v['slug']) ?>" maxlength="60" pattern="[a-z0-9\-]*" data-slug-target>
    <span class="hint">Alleen kleine letters, cijfers en streepjes. Laat leeg om het uit de titel te maken.</span></label>
  <label>Introtekst <textarea name="intro" rows="3" maxlength="600"><?= e($v['intro']) ?></textarea></label>
  <div class="two">
    <label>Link naar meer (optioneel) <input name="link_url" value="<?= e($v['link_url']) ?>" maxlength="500" placeholder="https://…"></label>
    <label>Linktekst <input name="link_label" value="<?= e($v['link_label']) ?>" maxlength="80" placeholder="leeg = domeinnaam"></label>
  </div>
  <fieldset>
    <legend>Weergave</legend>
    <?php foreach (LAYOUTS as $key => $label): ?>
      <label class="check"><input type="radio" name="layout" value="<?= e($key) ?>"<?= $v['layout'] === $key ? ' checked' : '' ?>> <?= e($label) ?></label>
    <?php endforeach; ?>
  </fieldset>
  <label class="check"><input type="checkbox" name="red_number"<?= $v['red_number'] ? ' checked' : '' ?>> Nummer in rood (accent)</label>
  <label class="check"><input type="checkbox" name="visible"<?= $v['visible'] ? ' checked' : '' ?>> Zichtbaar op de site</label>
  <div class="actions">
    <button class="btn btn-primary" type="submit">Opslaan</button>
    <a class="btn" href="index.php">Annuleren</a>
  </div>
</form>

<?php if ($s): ?>
<form class="panel danger" method="post">
  <?= csrf_field() ?>
  <input type="hidden" name="id" value="<?= (int) $id ?>">
  <input type="hidden" name="do" value="delete">
  <h2>Afdeling verwijderen</h2>
  <p>Dit verwijdert "<?= e($s['title']) ?>" met alle <?= count(items_for((int) $s['id'], false)) ?> items en hun afbeeldingen. Dat kan niet ongedaan worden gemaakt. Liever tijdelijk weg? Zet hem dan op onzichtbaar.</p>
  <label class="check"><input type="checkbox" name="confirm"> Ja, verwijder deze afdeling definitief</label>
  <button class="btn btn-danger" type="submit">Verwijderen</button>
</form>
<?php endif;
admin_foot();
