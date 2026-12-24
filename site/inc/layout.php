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
<meta name="theme-color" content="#f1f0ec">
<link rel="icon" href="<?= e($base) ?>favicon.ico" sizes="any">
<link rel="icon" href="<?= e($base) ?>assets/favicon.svg" type="image/svg+xml">
<link rel="apple-touch-icon" href="<?= e($base) ?>apple-touch-icon.png">
<link rel="preload" href="<?= e($base) ?>assets/fonts/inter-tight-latin-800-normal.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="<?= e($base) ?>assets/style.css?v=6">
<link rel="alternate" type="application/rss+xml" title="<?= e(setting('header_name')) ?> — Blog" href="<?= e($base) ?>blog/rss.php">
<?= $extraHead ?>
</head>
<body>
<a class="skip" href="#inhoud">Naar de inhoud</a>
<div class="page">
<?php
}

/**
 * SEO-kop voor een publieke pagina: canonical, Open Graph, Twitter-kaart en structured data (JSON-LD).
 * Opties: url (absoluut), title, description, type (website|article), image (absoluut),
 * published / modified (datum uit de database), jsonld (lijst met schema.org-objecten).
 */
function seo_head(array $o): string
{
    $url = (string) ($o['url'] ?? site_url());
    $image = (string) ($o['image'] ?? '') ?: site_url('assets/og-image.png');
    $tags = [
        '<link rel="canonical" href="' . e($url) . '">',
        '<meta property="og:site_name" content="' . e(setting('header_name')) . '">',
        '<meta property="og:locale" content="nl_NL">',
        '<meta property="og:type" content="' . e((string) ($o['type'] ?? 'website')) . '">',
        '<meta property="og:url" content="' . e($url) . '">',
        '<meta property="og:title" content="' . e((string) ($o['title'] ?? '')) . '">',
        '<meta property="og:description" content="' . e((string) ($o['description'] ?? '')) . '">',
        '<meta property="og:image" content="' . e($image) . '">',
    ];
    if (empty($o['image'])) {
        // Standaard deelafbeelding: vaste maat, zodat sociale media hem meteen goed tonen.
        $tags[] = '<meta property="og:image:width" content="1200">';
        $tags[] = '<meta property="og:image:height" content="630">';
        $tags[] = '<meta property="og:image:alt" content="' . e(setting('header_name')) . ' — Portfolio">';
    }
    if (!empty($o['published'])) {
        $tags[] = '<meta property="article:published_time" content="' . e(iso_date((string) $o['published'])) . '">';
    }
    if (!empty($o['modified'])) {
        $tags[] = '<meta property="article:modified_time" content="' . e(iso_date((string) $o['modified'])) . '">';
    }
    $tags[] = '<meta name="twitter:card" content="summary_large_image">';
    foreach ($o['jsonld'] ?? [] as $data) {
        $tags[] = json_ld($data);
    }
    return implode("\n", $tags);
}

/** Schema.org-object als <script type="application/ld+json">; JSON_HEX_TAG voorkomt dat tekst het script afsluit. */
function json_ld(array $data): string
{
    $data = ['@context' => 'https://schema.org'] + $data;
    $json = json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP);
    return '<script type="application/ld+json">' . $json . '</script>';
}

/** Datum uit de database (Nederlandse tijd) als ISO 8601 met tijdzone. */
function iso_date(string $datetime): string
{
    return date('c', strtotime($datetime) ?: time());
}

/** Kruimelpad als schema.org BreadcrumbList. @param array<array{0:string,1:string}> $trail [naam, absolute url] */
function breadcrumb_ld(array $trail): array
{
    $items = [];
    foreach (array_values($trail) as $i => [$name, $url]) {
        $items[] = ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $name, 'item' => $url];
    }
    return ['@type' => 'BreadcrumbList', 'itemListElement' => $items];
}

/** De eigenaar van de site als schema.org Person, met de links uit de voet als sameAs. */
function person_ld(): array
{
    $sameAs = array_values(array_filter(array_map(
        fn($l) => safe_url($l['url']),
        parse_links(setting('footer_links'))
    ), fn($u) => str_starts_with($u, 'http')));
    $person = [
        '@type' => 'Person',
        '@id' => site_url('#persoon'),
        'name' => setting('header_name'),
        'url' => site_url(),
        'description' => setting('hero_text'),
    ];
    if ($sameAs) {
        $person['sameAs'] = $sameAs;
    }
    return $person;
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

/** @param bool $countVisit false = de bezoekersteller wel tonen, maar deze pagina niet meetellen */
function page_end(bool $countVisit = true): void
{
    $base = site_path();
    ?>
<footer class="foot">
  <span class="foot-text"><?= e(setting('footer_text')) ?></span>
  <span class="foot-links">
    <?php foreach (parse_links(setting('footer_links')) as $l): ?>
      <a href="<?= e($l['url']) ?>" rel="me noopener"><?= e($l['label']) ?></a>
    <?php endforeach; ?>
  </span>
  <p class="foot-count" tabindex="0" aria-describedby="bezoekers-tip">Bezoekers <b id="bezoekers" data-teller="<?= e($base) ?>teller.php"><?= number_format(visitor_count(), 0, ',', '.') ?></b><span class="foot-tip" id="bezoekers-tip" role="tooltip">echt? zo veel?</span></p>
</footer>
</div>
<?php if ($countVisit): ?><script src="<?= e($base) ?>assets/teller.js?v=1" defer></script>
<?php endif; ?>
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
