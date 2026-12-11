<?php
declare(strict_types=1);
require __DIR__ . '/inc/bootstrap.php';

$sections = sections();
$footerLinks = parse_links(setting('footer_links'));

// Kop: regels uit de instelling, een punt aan het eind wordt rood.
$heroRaw = rtrim(setting('hero_title', 'Daan van Veen.'));
$heroDot = str_ends_with($heroRaw, '.');
if ($heroDot) {
    $heroRaw = substr($heroRaw, 0, -1);
}
$heroLines = array_map('e', preg_split('/\R/', $heroRaw) ?: []);
?><!doctype html>
<html lang="nl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e(setting('site_title')) ?></title>
<meta name="description" content="<?= e(setting('meta_description')) ?>">
<link rel="preload" href="assets/fonts/inter-tight-latin-800-normal.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="assets/style.css?v=2">
</head>
<body>
<a class="skip" href="#inhoud">Naar de inhoud</a>
<div class="page">

<header class="top">
  <span class="top-name"><?= e(setting('header_name')) ?></span>
  <span class="top-sub"><?= e(setting('header_sub')) ?></span>
  <nav class="top-nav" aria-label="Afdelingen">
    <?php foreach ($sections as $i => $s): ?>
      <a href="#<?= e($s['slug']) ?>"><?= sprintf('%02d', $i + 1) ?> <?= e($s['title']) ?></a>
    <?php endforeach; ?>
  </nav>
  <?php if (setting('show_admin_link', '1') === '1'): ?>
    <a class="top-admin" href="beheer/">Beheer</a>
  <?php endif; ?>
</header>

<section class="hero">
  <h1><?= implode('<br>', $heroLines) ?><?php if ($heroDot): ?><span class="dot">.</span><?php endif; ?></h1>
  <div class="hero-block" aria-hidden="true"></div>
  <p class="hero-text"><?= e(setting('hero_text')) ?></p>
</section>

<main id="inhoud">
<?php foreach ($sections as $i => $s):
    $items = items_for((int) $s['id']);
    $link = safe_url($s['link_url']);
    $hasMeta = (bool) array_filter($items, fn($it) => trim($it['meta']) !== '');
?>
<section class="sec" id="<?= e($s['slug']) ?>" aria-labelledby="t-<?= e($s['slug']) ?>">
  <p class="sec-num<?= $s['red_number'] ? ' is-red' : '' ?>" aria-hidden="true"><?= sprintf('%02d', $i + 1) ?></p>
  <div class="sec-head">
    <h2 id="t-<?= e($s['slug']) ?>"><?= e($s['title']) ?></h2>
    <?php if ($s['intro'] !== ''): ?><p><?= e($s['intro']) ?></p><?php endif; ?>
    <?php if ($link !== ''): ?>
      <a class="sec-link" href="<?= e($link) ?>"><?= e($s['link_label'] !== '' ? $s['link_label'] : url_host($link)) ?><?= is_external($link) ? ' ↗' : '' ?></a>
    <?php endif; ?>
  </div>

  <?php if (!$items): ?>
    <p class="sec-empty">Hier komt binnenkort iets. Echt.</p>

  <?php elseif ($s['layout'] === 'tegels'): ?>
    <div class="tiles">
      <?php foreach ($items as $it): $url = safe_url($it['url']); $tag = $url !== '' ? 'a' : 'div'; ?>
        <<?= $tag ?> class="tile"<?= $url !== '' ? ' href="' . e($url) . '"' : '' ?>>
          <?php if ($it['image'] !== ''): ?><img src="uploads/<?= e($it['image']) ?>" alt="" loading="lazy"><?php endif; ?>
          <?php if ($it['tag'] !== '' || $url !== ''): ?>
            <span class="mono-label"><?= e($it['tag'] !== '' ? $it['tag'] : url_host($url)) ?><?= is_external($url) ? ' ↗' : '' ?></span>
          <?php endif; ?>
          <b class="tile-title"><?= e($it['title']) ?></b>
          <?php if ($it['description'] !== ''): ?><span><?= e($it['description']) ?></span><?php endif; ?>
          <?php if ($it['meta'] !== ''): ?><span class="mono-label"><?= e($it['meta']) ?></span><?php endif; ?>
        </<?= $tag ?>>
      <?php endforeach; ?>
    </div>

  <?php elseif ($s['layout'] === 'blokken'): ?>
    <ul class="blocks">
      <?php foreach ($items as $it): $url = safe_url($it['url']); ?>
        <li>
          <?php if ($it['image'] !== ''): ?><img src="uploads/<?= e($it['image']) ?>" alt="" loading="lazy"><?php endif; ?>
          <?php if ($it['tag'] !== ''): ?><span class="mono-label is-red"><?= e(mb_strtoupper($it['tag'])) ?></span><?php endif; ?>
          <?php if ($url !== ''): ?>
            <a class="block-title" href="<?= e($url) ?>"><?= e($it['title']) ?><?= is_external($url) ? ' ↗' : '' ?></a>
          <?php else: ?>
            <b class="block-title"><?= e($it['title']) ?></b>
          <?php endif; ?>
          <?php if ($it['description'] !== ''): ?><p><?= e($it['description']) ?></p><?php endif; ?>
          <?php if ($it['meta'] !== ''): ?><span class="mono-label"><?= e($it['meta']) ?></span><?php endif; ?>
        </li>
      <?php endforeach; ?>
    </ul>

  <?php else: ?>
    <ul class="rows<?= $hasMeta ? ' has-meta' : '' ?>">
      <?php foreach ($items as $it): $url = safe_url($it['url']); ?>
        <li>
          <?php if ($url !== ''): ?>
            <a class="row-title" href="<?= e($url) ?>"><?= e($it['title']) ?><?= is_external($url) ? ' ↗' : '' ?></a>
          <?php else: ?>
            <b class="row-title"><?= e($it['title']) ?></b>
          <?php endif; ?>
          <span class="row-text"><?php if ($it['tag'] !== ''): ?><span class="mono-label is-red"><?= e(mb_strtoupper($it['tag'])) ?></span> <?php endif; ?><?= e($it['description']) ?></span>
          <?php if ($hasMeta): ?><span class="row-meta"><?= e($it['meta']) ?></span><?php endif; ?>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
</section>
<?php endforeach; ?>
</main>

<footer class="foot">
  <span class="foot-text"><?= e(setting('footer_text')) ?></span>
  <span class="foot-links">
    <?php foreach ($footerLinks as $l): ?>
      <a href="<?= e($l['url']) ?>" rel="me noopener"><?= e($l['label']) ?></a>
    <?php endforeach; ?>
  </span>
</footer>

</div>
</body>
</html>
