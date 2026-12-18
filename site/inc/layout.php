<?php
/**
 * Gedeelde kop en voet voor de publieke pagina's (homepage en blog).
 * Alle links zijn absoluut vanaf de site-root, zodat ze overal werken.
 */
declare(strict_types=1);

function page_start(string $title, string $description, string $extraHead = ''): void
{
    $base = site_path();
    ?><!doctype html>
<html lang="nl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?></title>
<meta name="description" content="<?= e($description) ?>">
<link rel="icon" href="<?= e($base) ?>favicon.ico" sizes="any">
<link rel="icon" href="<?= e($base) ?>assets/favicon.svg" type="image/svg+xml">
<link rel="apple-touch-icon" href="<?= e($base) ?>apple-touch-icon.png">
<link rel="preload" href="<?= e($base) ?>assets/fonts/inter-tight-latin-800-normal.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="<?= e($base) ?>assets/style.css?v=4">
<link rel="alternate" type="application/rss+xml" title="<?= e(setting('header_name')) ?> — Blog" href="<?= e($base) ?>blog/rss.php">
<?= $extraHead ?>
</head>
<body>
<a class="skip" href="#inhoud">Naar de inhoud</a>
<div class="page">
<?php
}

/** @param bool $onHome true = ankerlinks binnen de homepage, false = links terug naar de homepage */
function site_header(array $sections, bool $onHome = true): void
{
    $base = site_path();
    $home = $onHome ? '' : $base;
    ?>
<header class="top">
  <a class="top-name" href="<?= e($base) ?>"><?= e(setting('header_name')) ?></a>
  <span class="top-sub"><?= e(setting('header_sub')) ?></span>
  <nav class="top-nav" aria-label="Afdelingen">
    <?php foreach ($sections as $i => $s): ?>
      <a href="<?= e($home) ?>#<?= e($s['slug']) ?>"><?= sprintf('%02d', $i + 1) ?> <?= e($s['title']) ?></a>
    <?php endforeach; ?>
  </nav>
  <?php if (setting('show_admin_link', '1') === '1'): ?>
    <a class="top-admin" href="<?= e($base) ?>beheer/">Beheer</a>
  <?php endif; ?>
</header>
<?php
}

function page_end(): void
{
    ?>
<footer class="foot">
  <span class="foot-text"><?= e(setting('footer_text')) ?></span>
  <span class="foot-links">
    <?php foreach (parse_links(setting('footer_links')) as $l): ?>
      <a href="<?= e($l['url']) ?>" rel="me noopener"><?= e($l['label']) ?></a>
    <?php endforeach; ?>
  </span>
</footer>
</div>
</body>
</html>
<?php
}

/** Rij met datum, titel en samenvatting; gebruikt op de homepage en op /blog/. */
function post_rows(array $posts): void
{
    ?>
    <ul class="posts">
      <?php foreach ($posts as $p): ?>
        <li>
          <time class="post-date" datetime="<?= e(date('Y-m-d', strtotime($p['published_at']) ?: time())) ?>"><?= e(nl_date($p['published_at'])) ?></time>
          <a class="post-title" href="<?= e(post_url($p)) ?>"><?= e($p['title']) ?></a>
          <span class="post-excerpt"><?= e($p['excerpt'] !== '' ? $p['excerpt'] : make_excerpt($p['body'])) ?></span>
        </li>
      <?php endforeach; ?>
    </ul>
    <?php
}
