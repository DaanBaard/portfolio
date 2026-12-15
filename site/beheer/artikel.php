<?php
declare(strict_types=1);
require __DIR__ . '/../inc/admin.php';
require __DIR__ . '/../inc/html.php';
require_login();

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$p = $id ? post($id) : null;
if ($id && !$p) {
    flash('Dat artikel bestaat niet (meer).', 'error');
    redirect('blog.php');
}
$errors = [];
$v = $p ?? ['title' => '', 'slug' => '', 'excerpt' => '', 'body' => '', 'cover' => '', 'status' => 'concept', 'published_at' => now_local()];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();

    /* Verwijderen */
    if (($_POST['do'] ?? '') === 'delete' && $p) {
        if (!isset($_POST['confirm'])) {
            $errors[] = 'Vink "Ja, verwijder" aan om het artikel echt te verwijderen.';
        } else {
            db()->prepare('DELETE FROM posts WHERE id = ?')->execute([$p['id']]);
            delete_unused_images(array_merge(uploads_in($p['body']), $p['cover'] !== '' ? [$p['cover']] : []));
            flash('"' . $p['title'] . '" is verwijderd.');
            redirect('blog.php');
        }
    } else {
        /* Opslaan */
        $saved = [];
        $v = [
            'title'        => post_str('title', 200),
            'slug'         => slugify(post_str('slug', 100) ?: post_str('title', 200)),
            'excerpt'      => post_str('excerpt', 400),
            'body'         => clean_html((string) ($_POST['body'] ?? ''), $saved),
            'cover'        => $p['cover'] ?? '',
            'status'       => ($_POST['status'] ?? '') === 'gepubliceerd' ? 'gepubliceerd' : 'concept',
            'published_at' => $p['published_at'] ?? now_local(),
        ];
        $date = trim((string) ($_POST['published_at'] ?? ''));
        if ($date !== '') {
            $t = DateTime::createFromFormat('Y-m-d\TH:i', $date) ?: DateTime::createFromFormat('Y-m-d H:i:s', $date);
            if ($t) {
                $v['published_at'] = $t->format('Y-m-d H:i:s');
            } else {
                $errors[] = 'De publicatiedatum klopt niet.';
            }
        }
        if ($v['title'] === '') {
            $errors[] = 'Geef het artikel een titel.';
        }
        if ($v['status'] === 'gepubliceerd' && plain_text($v['body']) === '' && !str_contains($v['body'], '<img')) {
            $errors[] = 'Een artikel zonder tekst kun je niet publiceren. Sla het op als concept.';
        }
        $st = db()->prepare('SELECT COUNT(*) FROM posts WHERE slug = ? AND id != ?');
        $st->execute([$v['slug'], $id]);
        if ((int) $st->fetchColumn() > 0) {
            $errors[] = 'Het webadres "blog/' . $v['slug'] . '" is al in gebruik. Pas het adres aan.';
        }

        $newCover = '';
        if (!$errors) {
            try {
                $newCover = handle_image_upload('cover');
            } catch (RuntimeException $ex) {
                $errors[] = $ex->getMessage();
            }
        }

        if ($errors) {
            // Niet opgeslagen: net geplakte afbeeldingen weer opruimen.
            foreach ($saved as $f) {
                delete_image($f);
            }
            if ($newCover !== '') {
                delete_image($newCover);
            }
        } else {
            $oldCover = $v['cover'];
            if ($newCover !== '') {
                $v['cover'] = $newCover;
            } elseif (isset($_POST['remove_cover'])) {
                $v['cover'] = '';
            }
            if ($p) {
                db()->prepare("UPDATE posts SET title=?, slug=?, excerpt=?, body=?, cover=?, status=?, published_at=?, updated_at=? WHERE id=?")
                    ->execute([$v['title'], $v['slug'], $v['excerpt'], $v['body'], $v['cover'], $v['status'], $v['published_at'], now_local(), $id]);
                $removed = array_diff(uploads_in($p['body']), uploads_in($v['body']));
                if ($oldCover !== '' && $oldCover !== $v['cover']) {
                    $removed[] = $oldCover;
                }
                delete_unused_images($removed);
            } else {
                db()->prepare('INSERT INTO posts(title, slug, excerpt, body, cover, status, published_at, created_at, updated_at) VALUES(?,?,?,?,?,?,?,?,?)')
                    ->execute([$v['title'], $v['slug'], $v['excerpt'], $v['body'], $v['cover'], $v['status'], $v['published_at'], now_local(), now_local()]);
                $id = (int) db()->lastInsertId();
            }
            $live = $v['status'] === 'gepubliceerd' && $v['published_at'] <= now_local();
            flash('"' . $v['title'] . '" opgeslagen' . ($v['status'] === 'concept' ? ' als concept.' : ($live ? ' en staat online.' : ' en verschijnt op ' . nl_date($v['published_at']) . '.')));
            redirect('artikel.php?id=' . $id);
        }
    }
}

/** Verwijdert afbeeldingen die nergens meer gebruikt worden (andere artikelen, omslagen of items). */
function delete_unused_images(array $names): void
{
    foreach (array_unique($names) as $name) {
        $st = db()->prepare('SELECT (SELECT COUNT(*) FROM posts WHERE body LIKE ? OR cover = ?) + (SELECT COUNT(*) FROM items WHERE image = ?)');
        $st->execute(['%uploads/' . $name . '"%', $name, $name]);
        if ((int) $st->fetchColumn() === 0) {
            delete_image($name);
        }
    }
}

// Google Docs geeft vet/schuin door via style-attributen; zonder 'unsafe-inline' voor stijlen
// leest de editor die niet. Scripts blijven streng beperkt tot de eigen site.
header("Content-Security-Policy: default-src 'self'; img-src 'self' data: blob: https:; style-src 'self' 'unsafe-inline'; script-src 'self'; frame-ancestors 'none'; form-action 'self'; base-uri 'none'");

$editorHead = '<link rel="stylesheet" href="../assets/vendor/quill/quill.snow.css?v=2.0.3">'
    . "\n" . '<script src="../assets/vendor/quill/quill.js?v=2.0.3" defer></script>'
    . "\n" . '<script src="../assets/editor.js?v=5" defer></script>';
admin_head($p ? 'Artikel bewerken' : 'Nieuw artikel', true, $editorHead);
foreach ($errors as $err): ?>
  <p class="flash flash-error" role="alert"><?= e($err) ?></p>
<?php endforeach; ?>

<form class="form article-form" method="post" enctype="multipart/form-data" data-editor-form>
  <?= csrf_field() ?>
  <input type="hidden" name="id" value="<?= (int) $id ?>">
  <input type="hidden" name="MAX_FILE_SIZE" value="<?= MAX_UPLOAD_BYTES ?>">

  <div class="article-main">
    <label class="title-field"><span class="sr">Titel</span>
      <input name="title" value="<?= e($v['title']) ?>" required maxlength="200" placeholder="Titel van je artikel" data-slug-source>
    </label>

    <div class="editor-wrap">
      <div id="toolbar" class="editor-toolbar" role="toolbar" aria-label="Opmaak">
        <span class="ql-formats">
          <select class="ql-header" aria-label="Kopniveau"><option value="2">Kop</option><option value="3">Tussenkop</option><option selected>Tekst</option></select>
        </span>
        <span class="ql-formats">
          <button type="button" class="ql-bold" aria-label="Vet"></button>
          <button type="button" class="ql-italic" aria-label="Schuin"></button>
          <button type="button" class="ql-underline" aria-label="Onderstreept"></button>
          <button type="button" class="ql-strike" aria-label="Doorgestreept"></button>
        </span>
        <span class="ql-formats">
          <button type="button" class="ql-list" value="bullet" aria-label="Opsomming"></button>
          <button type="button" class="ql-list" value="ordered" aria-label="Genummerde lijst"></button>
          <button type="button" class="ql-blockquote" aria-label="Citaat"></button>
          <button type="button" class="ql-code-block" aria-label="Code"></button>
        </span>
        <span class="ql-formats">
          <button type="button" class="ql-link" aria-label="Link"></button>
          <button type="button" class="ql-image" aria-label="Afbeelding"></button>
          <button type="button" class="ql-clean" aria-label="Opmaak weghalen"></button>
        </span>
      </div>
      <div id="editor" class="editor" data-upload-url="upload.php" data-csrf="<?= e(csrf_token()) ?>"></div>
      <template id="editor-initial"><?= render_body($v['body']) ?></template>
      <textarea name="body" id="body-field" class="editor-fallback" rows="20" aria-label="Tekst van het artikel"><?= e(render_body($v['body'])) ?></textarea>
      <p class="hint editor-status" aria-live="polite">Tip: plak gerust vanuit Word of Google Docs. Afbeeldingen kun je ook rechtstreeks in de tekst plakken of slepen.</p>
    </div>
  </div>

  <aside class="article-side">
    <fieldset>
      <legend>Publiceren</legend>
      <label class="check"><input type="radio" name="status" value="concept"<?= $v['status'] === 'concept' ? ' checked' : '' ?>> Concept (alleen jij ziet het)</label>
      <label class="check"><input type="radio" name="status" value="gepubliceerd"<?= $v['status'] === 'gepubliceerd' ? ' checked' : '' ?>> Gepubliceerd</label>
      <label>Datum <input type="datetime-local" name="published_at" value="<?= e(date('Y-m-d\TH:i', strtotime($v['published_at']) ?: time())) ?>">
        <span class="hint">Een datum in de toekomst = het artikel verschijnt vanzelf op dat moment.</span></label>
      <div class="actions">
        <button class="btn btn-primary" type="submit">Opslaan</button>
        <?php if ($p): ?><a class="btn" href="voorbeeld.php?id=<?= (int) $id ?>" target="_blank" rel="noopener">Voorbeeld ↗</a><?php endif; ?>
      </div>
    </fieldset>
    <fieldset>
      <legend>Details</legend>
      <label>Webadres <span class="hint">daan.gitaarwinkels.com/blog/…</span>
        <input name="slug" value="<?= e($v['slug']) ?>" maxlength="100" pattern="[a-z0-9\-]*" data-slug-target></label>
      <label>Korte samenvatting (optioneel)
        <textarea name="excerpt" rows="4" maxlength="400" placeholder="Leeg = de eerste zinnen van je artikel"><?= e($v['excerpt']) ?></textarea></label>
    </fieldset>
    <fieldset>
      <legend>Omslagafbeelding (optioneel)</legend>
      <?php if ($v['cover'] !== ''): ?>
        <img class="preview" src="../uploads/<?= e($v['cover']) ?>" alt="Huidige omslag">
        <label class="check"><input type="checkbox" name="remove_cover"> Omslag weghalen</label>
      <?php endif; ?>
      <label><?= $v['cover'] !== '' ? 'Vervangen door' : 'Uploaden' ?> <input type="file" name="cover" accept="image/jpeg,image/png,image/webp,image/gif">
        <span class="hint">JPG, PNG, WebP of GIF, max. 5 MB. Ook gebruikt als plaatje bij delen op sociale media.</span></label>
    </fieldset>
  </aside>
</form>

<?php if ($p): ?>
<form class="panel danger narrow" method="post">
  <?= csrf_field() ?>
  <input type="hidden" name="id" value="<?= (int) $id ?>">
  <input type="hidden" name="do" value="delete">
  <h2>Artikel verwijderen</h2>
  <p>Dit verwijdert "<?= e($p['title']) ?>" en de afbeeldingen die alleen in dit artikel staan. Dat kan niet ongedaan worden gemaakt. Liever tijdelijk offline? Zet het op concept.</p>
  <label class="check"><input type="checkbox" name="confirm"> Ja, verwijder dit artikel definitief</label>
  <button class="btn btn-danger" type="submit">Verwijderen</button>
</form>
<?php endif;
admin_foot();
