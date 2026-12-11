<?php
declare(strict_types=1);
require __DIR__ . '/../inc/admin.php';
require_login();

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$it = $id ? item($id) : null;
if ($id && !$it) {
    flash('Dat item bestaat niet (meer).', 'error');
    redirect('index.php');
}
$allSections = sections(false);
if (!$allSections) {
    flash('Maak eerst een afdeling aan.', 'error');
    redirect('sectie.php');
}
$sectionIds = array_map('intval', array_column($allSections, 'id'));
$defaultSection = (int) ($_GET['sectie'] ?? 0);
if (!in_array($defaultSection, $sectionIds, true)) {
    $defaultSection = $sectionIds[0];
}

$errors = [];
$v = $it ?? ['section_id' => $defaultSection, 'title' => '', 'description' => '', 'url' => '', 'tag' => '', 'meta' => '', 'image' => '', 'visible' => 1];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();

    /* Verwijderen */
    if (($_POST['do'] ?? '') === 'delete' && $it) {
        if (!isset($_POST['confirm'])) {
            $errors[] = 'Vink "Ja, verwijder" aan om het item echt te verwijderen.';
        } else {
            delete_image($it['image']);
            db()->prepare('DELETE FROM items WHERE id = ?')->execute([$it['id']]);
            flash('"' . $it['title'] . '" is verwijderd.');
            redirect('index.php');
        }
    } else {
        /* Opslaan */
        $v = [
            'section_id'  => (int) ($_POST['section_id'] ?? 0),
            'title'       => post_str('title', 120),
            'description' => post_str('description', 1000),
            'url'         => post_str('url', 500),
            'tag'         => post_str('tag', 40),
            'meta'        => post_str('meta', 40),
            'image'       => $it['image'] ?? '',
            'visible'     => post_bool('visible'),
        ];
        if (!in_array($v['section_id'], $sectionIds, true)) {
            $errors[] = 'Kies een afdeling.';
        }
        if ($v['title'] === '') {
            $errors[] = 'Geef het item een titel.';
        }
        if ($v['url'] !== '' && safe_url($v['url']) === '') {
            $errors[] = 'De link moet beginnen met https:// (of een pad op je eigen site zijn).';
        }
        $v['url'] = safe_url($v['url']);

        $newImage = '';
        if (!$errors) {
            try {
                $newImage = handle_image_upload('image');
            } catch (RuntimeException $ex) {
                $errors[] = $ex->getMessage();
            }
        }

        if (!$errors) {
            $oldImage = $v['image'];
            if ($newImage !== '') {
                $v['image'] = $newImage;
            } elseif (isset($_POST['remove_image'])) {
                $v['image'] = '';
            }
            $movedSection = $it && (int) $it['section_id'] !== $v['section_id'];

            if ($it) {
                db()->prepare("UPDATE items SET section_id=?, title=?, description=?, url=?, tag=?, meta=?, image=?, visible=?, updated_at=datetime('now')"
                    . ($movedSection ? ', sort=?' : '') . ' WHERE id=?')
                    ->execute(array_merge(
                        [$v['section_id'], $v['title'], $v['description'], $v['url'], $v['tag'], $v['meta'], $v['image'], $v['visible']],
                        $movedSection ? [next_sort('items', $v['section_id'])] : [],
                        [$id]
                    ));
                flash('"' . $v['title'] . '" opgeslagen.');
            } else {
                db()->prepare('INSERT INTO items(section_id, title, description, url, tag, meta, image, visible, sort) VALUES(?,?,?,?,?,?,?,?,?)')
                    ->execute([$v['section_id'], $v['title'], $v['description'], $v['url'], $v['tag'], $v['meta'], $v['image'], $v['visible'], next_sort('items', $v['section_id'])]);
                flash('"' . $v['title'] . '" toegevoegd.');
            }
            if ($oldImage !== '' && $oldImage !== $v['image']) {
                delete_image($oldImage);
            }
            redirect('index.php');
        } elseif ($newImage !== '') {
            delete_image($newImage);
        }
    }
}

admin_head($it ? 'Item bewerken' : 'Nieuw item');
foreach ($errors as $err): ?>
  <p class="flash flash-error" role="alert"><?= e($err) ?></p>
<?php endforeach; ?>

<form class="panel form" method="post" enctype="multipart/form-data">
  <?= csrf_field() ?>
  <input type="hidden" name="id" value="<?= (int) $id ?>">
  <input type="hidden" name="MAX_FILE_SIZE" value="<?= MAX_UPLOAD_BYTES ?>">
  <label>Afdeling
    <select name="section_id">
      <?php foreach ($allSections as $sec): ?>
        <option value="<?= (int) $sec['id'] ?>"<?= (int) $v['section_id'] === (int) $sec['id'] ? ' selected' : '' ?>><?= e($sec['title']) ?> — <?= e(LAYOUTS[$sec['layout']] ?? $sec['layout']) ?></option>
      <?php endforeach; ?>
    </select>
  </label>
  <label>Titel <input name="title" value="<?= e($v['title']) ?>" required maxlength="120"></label>
  <label>Omschrijving <textarea name="description" rows="3" maxlength="1000"><?= e($v['description']) ?></textarea></label>
  <label>Link <input name="url" value="<?= e($v['url']) ?>" maxlength="500" placeholder="https://…"></label>
  <div class="two">
    <label>Label (optioneel) <input name="tag" value="<?= e($v['tag']) ?>" maxlength="40" placeholder="bijv. Materiaal">
      <span class="hint">Rood, in kleine letters. Bij tegels vervangt het de domeinnaam.</span></label>
    <label>Extra rechts (optioneel) <input name="meta" value="<?= e($v['meta']) ?>" maxlength="40" placeholder="bijv. v1.4">
      <span class="hint">Klein, rechts uitgelijnd. Handig voor versies of jaartallen.</span></label>
  </div>
  <fieldset>
    <legend>Afbeelding (getoond bij tegels en blokken)</legend>
    <?php if ($v['image'] !== ''): ?>
      <img class="preview" src="../uploads/<?= e($v['image']) ?>" alt="Huidige afbeelding">
      <label class="check"><input type="checkbox" name="remove_image"> Afbeelding weghalen</label>
    <?php endif; ?>
    <label><?= $v['image'] !== '' ? 'Vervangen door' : 'Uploaden' ?> <input type="file" name="image" accept="image/jpeg,image/png,image/webp,image/gif">
      <span class="hint">JPG, PNG, WebP of GIF, maximaal 5 MB. Liggend 16:10 werkt het best.</span></label>
  </fieldset>
  <label class="check"><input type="checkbox" name="visible"<?= $v['visible'] ? ' checked' : '' ?>> Zichtbaar op de site</label>
  <div class="actions">
    <button class="btn btn-primary" type="submit">Opslaan</button>
    <a class="btn" href="index.php">Annuleren</a>
  </div>
</form>

<?php if ($it): ?>
<form class="panel danger" method="post">
  <?= csrf_field() ?>
  <input type="hidden" name="id" value="<?= (int) $id ?>">
  <input type="hidden" name="do" value="delete">
  <h2>Item verwijderen</h2>
  <p>Dit verwijdert "<?= e($it['title']) ?>"<?= $it['image'] ? ' en de afbeelding' : '' ?>. Dat kan niet ongedaan worden gemaakt.</p>
  <label class="check"><input type="checkbox" name="confirm"> Ja, verwijder dit item definitief</label>
  <button class="btn btn-danger" type="submit">Verwijderen</button>
</form>
<?php endif;
admin_foot();
