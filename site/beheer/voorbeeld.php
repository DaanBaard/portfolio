<?php
/** Voorbeeld van een artikel (ook concepten), alleen voor de ingelogde beheerder. */
declare(strict_types=1);
require __DIR__ . '/../inc/admin.php';
require __DIR__ . '/../inc/layout.php';
require_login();

$p = post((int) ($_GET['id'] ?? 0));
if (!$p) {
    flash('Dat artikel bestaat niet (meer).', 'error');
    redirect('blog.php');
}
header_remove('Content-Security-Policy');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data: https:; style-src 'self'; script-src 'none'; frame-ancestors 'none'; base-uri 'none'");

page_start('Voorbeeld: ' . $p['title'], '', '<meta name="robots" content="noindex">');
site_header(sections(), false); ?>
<p class="preview-bar">Voorbeeld — <?= $p['status'] === 'concept' ? 'dit artikel is nog een concept en niet zichtbaar voor bezoekers' : 'zo ziet het artikel eruit' ?>. <a href="artikel.php?id=<?= (int) $p['id'] ?>">← Terug naar bewerken</a></p>
<main id="inhoud">
  <article class="article">
    <header class="article-head">
      <p class="article-meta"><?= e(nl_date($p['published_at'])) ?> · <?= reading_minutes($p['body']) ?> min lezen</p>
      <h1><?= e($p['title']) ?></h1>
      <?php if ($p['excerpt'] !== ''): ?><p class="article-lead"><?= e($p['excerpt']) ?></p><?php endif; ?>
    </header>
    <?php if ($p['cover'] !== ''): ?>
      <figure class="article-cover"><img src="<?= e(site_path() . 'uploads/' . $p['cover']) ?>" alt=""></figure>
    <?php endif; ?>
    <div class="prose"><?= render_body($p['body']) ?></div>
  </article>
</main>
<?php page_end(false);
