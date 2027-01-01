<?php
require_once __DIR__ . '/includes/content.php';
require_once __DIR__ . '/includes/icons.php';

$c = load_content();
$s = $c['site'];
redirect_to_canonical($s);
$ideas = array_values(array_filter($c['gift_ideas'], fn($x) => $x['title'] !== ''));
$faq = array_values(array_filter($c['faq'], fn($x) => $x['question'] !== '' && $x['answer'] !== ''));
$shirts = array_values(array_filter($c['shirts'], fn($x) => $x['visible'] && $x['img'] !== ''));
$slides = array_values(array_filter($c['slides'], fn($x) => $x['img'] !== ''));

/** Link openen in nieuw tabblad als hij naar een andere site gaat. */
function ext(string $url): string
{
    return preg_match('~^https?://~i', $url) ? ' target="_blank" rel="noopener"' : '';
}
function maybe_link(string $url, string $inner, string $class = ''): string
{
    if ($url === '') return $inner;
    return '<a href="' . e($url) . '"' . ext($url) . ($class ? ' class="' . $class . '"' : '') . '>' . $inner . '</a>';
}
function stars(int $n): string
{
    $o = '<span class="stars" role="img" aria-label="' . $n . ' van 5 sterren">';
    for ($i = 1; $i <= 5; $i++) $o .= icon($i <= $n ? 'star' : 'star-o', 17);
    return $o . '</span>';
}
$v = @filemtime(__DIR__ . '/assets/style.css') ?: 1;

// --- Vindbaarheid ---
$base = site_url($s);
$pageTitle = $s['seo_title'] !== '' ? $s['seo_title'] : DEFAULT_SEO_TITLE;
$desc = $s['description'] !== '' ? $s['description'] : DEFAULT_DESCRIPTION;
$shareImg = abs_url($s['share_image'] !== '' ? $s['share_image'] : 'assets/img/og-image.png', $base);
$sameAs = array_values(array_filter([$s['instagram'], $s['shop_url']]));
$ld = [
    '@context' => 'https://schema.org',
    '@graph' => [
        array_filter([
            '@type' => 'Organization',
            '@id' => $base . '#organisatie',
            'name' => $s['title'],
            'alternateName' => ['whjdsv', 'whjdsv.nl'],
            'description' => $desc,
            'url' => $base,
            'logo' => $base . 'assets/img/logo.png',
            'email' => $s['email'] ?: null,
            'sameAs' => $sameAs ?: null,
        ]),
        [
            '@type' => 'WebSite',
            '@id' => $base . '#website',
            'name' => $s['title'],
            'url' => $base,
            'inLanguage' => 'nl-NL',
            'description' => $desc,
            'publisher' => ['@id' => $base . '#organisatie'],
        ],
        [
            '@type' => 'ItemList',
            'name' => $c['shirts_section']['heading'],
            'itemListElement' => array_map(fn($sh, $i) => array_filter([
                '@type' => 'ListItem',
                'position' => $i + 1,
                'name' => $sh['title'],
                'url' => $sh['link'] ?: null,
                'image' => abs_url($sh['img'], $base) ?: null,
            ]), $shirts, array_keys($shirts)),
        ],
    ],
];
if ($faq) {
    $ld['@graph'][] = [
        '@type' => 'FAQPage',
        '@id' => $base . '#vragen',
        'inLanguage' => 'nl-NL',
        'mainEntity' => array_map(fn($q) => [
            '@type' => 'Question',
            'name' => $q['question'],
            'acceptedAnswer' => ['@type' => 'Answer', 'text' => preg_replace('/\s+/u', ' ', $q['answer'])],
        ], $faq),
    ];
}
?><!DOCTYPE html>
<html lang="nl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle) ?></title>
<meta name="description" content="<?= e($desc) ?>">
<link rel="canonical" href="<?= e($base) ?>">
<meta name="robots" content="index, follow, max-image-preview:large">
<?php if ($s['google_verification'] !== ''): ?><meta name="google-site-verification" content="<?= e($s['google_verification']) ?>">
<?php endif; ?>
<meta name="theme-color" content="#1A1A1A">
<meta property="og:type" content="website">
<meta property="og:locale" content="nl_NL">
<meta property="og:site_name" content="<?= e($s['title']) ?>">
<meta property="og:title" content="<?= e($pageTitle) ?>">
<meta property="og:description" content="<?= e($desc) ?>">
<meta property="og:url" content="<?= e($base) ?>">
<?php if ($shareImg): ?><meta property="og:image" content="<?= e($shareImg) ?>">
<?php if ($s['share_image'] === ''): ?><meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<?php endif; ?>
<meta name="twitter:image" content="<?= e($shareImg) ?>">
<?php endif; ?>
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="<?= e($pageTitle) ?>">
<meta name="twitter:description" content="<?= e($desc) ?>">
<script type="application/ld+json"><?= json_encode($ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
<link rel="icon" href="favicon.ico" sizes="48x48">
<link rel="icon" href="assets/img/icon-192.png" type="image/png" sizes="192x192">
<link rel="apple-touch-icon" href="assets/img/apple-touch-icon.png">
<link rel="preload" href="assets/fonts/bebas-neue-latin-400-normal.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="assets/style.css?v=<?= $v ?>">
</head>
<body>
<a class="skip" href="#inhoud">Ga naar de inhoud</a>

<div class="topbar">
  <div class="wrap topbar-inner">
    <span><?= e($s['tagline1']) ?></span>
    <span><?= e($s['tagline2']) ?></span>
    <span><?= e($s['tagline3']) ?></span>
    <span class="topbar-social">
      <?php if ($s['instagram']): ?><a href="<?= e($s['instagram']) ?>" target="_blank" rel="noopener" aria-label="Instagram"><?= icon('instagram', 17) ?></a><?php endif; ?>
    </span>
  </div>
</div>

<header class="hero" id="home">
  <div class="hero-stripes" aria-hidden="true"><span class="st-pink"></span><span class="st-cyan"></span></div>
  <div class="wrap hero-grid">
    <div class="hero-left">
      <div class="brand-row">
        <a class="brand" href="#home"><img class="brand-logo" src="assets/img/logo-klein.png" alt="Logo whjdsv" width="64" height="64"><span><?= e($s['title']) ?></span></a>
        <?php if ($s['instagram']): ?><a class="brand-heart" href="<?= e($s['instagram']) ?>" target="_blank" rel="noopener" aria-label="Volg ons op Instagram"><?= icon('heart', 24) ?></a><?php endif; ?>
      </div>
      <nav class="mainnav" aria-label="Hoofdmenu">
        <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="menu"><?= icon('menu', 22) ?><span>Menu</span></button>
        <ul id="menu">
          <li><a href="#home">Home</a></li>
          <li><a href="#over">Over</a></li>
          <?php if ($s['shop_url']): ?><li><a href="<?= e($s['shop_url']) ?>" target="_blank" rel="noopener">Shop</a></li><?php endif; ?>
          <li><a href="#hip">Hip</a></li>
          <?php if ($ideas): ?><li><a href="#cadeau">Cadeaus</a></li><?php endif; ?>
        </ul>
      </nav>
      <div class="hero-text" id="inhoud">
        <h1><?= e($c['hero']['heading']) ?></h1>
        <?= paragraphs($c['hero']['text']) ?>
        <?php if ($c['hero']['button_text'] && $c['hero']['button_link']): ?>
          <a class="btn btn-yellow" href="<?= e($c['hero']['button_link']) ?>"<?= ext($c['hero']['button_link']) ?>><?= e($c['hero']['button_text']) ?></a>
        <?php endif; ?>
      </div>
    </div>
    <?php if ($slides): ?>
    <div class="hero-right">
      <div class="slider" data-slider aria-roledescription="carrousel" aria-label="Shirts in beeld">
        <div class="slides">
          <?php foreach ($slides as $i => $sl): ?>
          <figure class="slide<?= $i === 0 ? ' is-active' : '' ?>" aria-hidden="<?= $i === 0 ? 'false' : 'true' ?>">
            <?= maybe_link($sl['link'], '<img src="' . e($sl['img']) . '" alt="' . e($sl['alt']) . '"' . ($i ? ' loading="lazy"' : ' fetchpriority="high"') . ' width="500" height="460">') ?>
            <?php if ($sl['caption']): ?><figcaption><?= e($sl['caption']) ?></figcaption><?php endif; ?>
          </figure>
          <?php endforeach; ?>
        </div>
        <?php if (count($slides) > 1): ?>
        <div class="slider-nav">
          <button type="button" data-prev aria-label="Vorige"><?= icon('chev-l', 18) ?></button>
          <span class="dots"><?php foreach ($slides as $i => $sl): ?><button type="button" data-dot="<?= $i ?>" aria-label="Afbeelding <?= $i + 1 ?>"<?= $i === 0 ? ' aria-current="true"' : '' ?>></button><?php endforeach; ?></span>
          <button type="button" data-next aria-label="Volgende"><?= icon('chev-r', 18) ?></button>
        </div>
        <?php endif; ?>
      </div>
    </div>
    <?php endif; ?>
  </div>
  <svg class="waves" viewBox="0 0 1440 200" preserveAspectRatio="none" aria-hidden="true">
    <path d="M0 95 C 260 40, 470 60, 720 95 S 1180 150, 1440 40" stroke="#fff"/>
    <path d="M0 125 C 260 70, 470 90, 720 125 S 1180 180, 1440 70" stroke="#FFC107"/>
    <path d="M0 155 C 260 100, 470 120, 720 155 S 1180 210, 1440 100" stroke="#4DD0E1"/>
    <path d="M0 185 C 260 130, 470 150, 720 185 S 1180 240, 1440 130" stroke="#E4305D"/>
  </svg>
</header>

<main>
  <section class="products" id="hip">
    <div class="wrap">
      <h2 class="section-title"><?= e($c['shirts_section']['heading']) ?></h2>
      <div class="section-intro"><?= paragraphs($c['shirts_section']['text']) ?></div>
      <div class="product-grid">
        <?php foreach ($shirts as $sh): ?>
        <article class="product">
          <div class="product-img"><?= maybe_link($sh['link'], '<img src="' . e($sh['img']) . '" alt="' . e($sh['alt']) . '" loading="lazy" width="600" height="600">') ?></div>
          <div class="product-info">
            <h3><?= e($sh['title']) ?></h3>
            <?php if ($sh['subtitle']): ?><p class="product-sub"><?= e($sh['subtitle']) ?></p><?php endif; ?>
            <?php if ($sh['colors']): ?><p class="product-colors"><?= e($sh['colors']) ?></p><?php endif; ?>
            <div class="product-foot">
              <?php if ($sh['rating'] > 0): ?><span class="reviews">Reviews: <?= stars($sh['rating']) ?></span><?php else: ?><span></span><?php endif; ?>
              <?php if ($sh['link']): ?><a class="btn btn-yellow btn-small" href="<?= e($sh['link']) ?>"<?= ext($sh['link']) ?>>Shop hier <?= icon('cart', 14) ?></a><?php endif; ?>
            </div>
          </div>
        </article>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <?php if ($ideas || $c['gifts']['heading'] !== ''): ?>
  <section class="gifts" id="cadeau">
    <div class="wrap">
      <h2 class="section-title"><?= e($c['gifts']['heading']) ?></h2>
      <div class="section-intro"><?= paragraphs($c['gifts']['text']) ?></div>
      <?php if ($ideas): ?>
      <ul class="gift-grid">
        <?php foreach ($ideas as $g): ?>
        <li class="gift"><?= icon('gift', 28) ?><h3><?= e($g['title']) ?></h3><?= paragraphs($g['text']) ?></li>
        <?php endforeach; ?>
      </ul>
      <?php endif; ?>
      <?php if ($c['gifts']['button_text'] && $c['gifts']['button_link']): ?>
        <p class="gift-cta"><a class="btn btn-yellow" href="<?= e($c['gifts']['button_link']) ?>"<?= ext($c['gifts']['button_link']) ?>><?= e($c['gifts']['button_text']) ?> <?= icon('cart', 14) ?></a></p>
      <?php endif; ?>
    </div>
  </section>
  <?php endif; ?>

  <section class="about" id="over">
    <div class="wrap about-grid">
      <div class="collage">
        <?php foreach ($c['about']['images'] as $i => $im): if ($im['img'] === '') continue; ?>
          <div class="collage-<?= $i + 1 ?>"><?= maybe_link($im['link'], '<img src="' . e($im['img']) . '" alt="' . e($im['alt']) . '" loading="lazy">') ?></div>
        <?php endforeach; ?>
      </div>
      <div class="about-text">
        <?php if ($c['about']['label']): ?><p class="eyebrow"><?= e($c['about']['label']) ?></p><?php endif; ?>
        <h2><?= e($c['about']['heading']) ?></h2>
        <?= paragraphs($c['about']['text']) ?>
        <div class="features">
          <div class="feature">
            <?= icon('shield', 34) ?>
            <h3><?= e($c['about']['block1_title']) ?></h3>
            <?= paragraphs($c['about']['block1_text']) ?>
          </div>
          <div class="feature">
            <?= icon('award', 34) ?>
            <h3><?= e($c['about']['block2_title']) ?></h3>
            <?= paragraphs($c['about']['block2_text']) ?>
          </div>
        </div>
      </div>
    </div>
  </section>

  <?php if ($faq): ?>
  <section class="faq" id="vragen">
    <div class="wrap faq-wrap">
      <h2 class="section-title">Veelgestelde vragen</h2>
      <?php foreach ($faq as $i => $q): ?>
      <details class="faq-item"<?= $i === 0 ? ' open' : '' ?>>
        <summary><h3><?= e($q['question']) ?></h3></summary>
        <div class="faq-answer"><?= paragraphs($q['answer']) ?></div>
      </details>
      <?php endforeach; ?>
    </div>
  </section>
  <?php endif; ?>
</main>

<footer class="footer">
  <div class="wrap footer-grid">
    <div>
      <h2><?= e($c['footer']['heading']) ?></h2>
      <?= paragraphs($c['footer']['text']) ?>
      <div class="footer-social">
        <?php if ($s['instagram']): ?><a href="<?= e($s['instagram']) ?>" target="_blank" rel="noopener" aria-label="Instagram"><?= icon('instagram', 20) ?></a><?php endif; ?>
      </div>
    </div>
    <?php if ($s['email'] || $s['website']): ?>
    <div>
      <h2><?= e($c['footer']['contact_heading']) ?></h2>
      <ul class="contact">
        <?php if ($s['email']): ?><li><span class="ci"><?= icon('mail', 16) ?></span><a href="mailto:<?= e($s['email']) ?>"><?= e($s['email']) ?></a></li><?php endif; ?>
        <?php if ($s['website']): ?><li><span class="ci"><?= icon('globe', 16) ?></span><a href="<?= e($s['website']) ?>"><?= e(preg_replace('~/$~', '', $s['website'])) ?></a></li><?php endif; ?>
      </ul>
    </div>
    <?php endif; ?>
  </div>
  <p class="copyright">© <?= date('Y') ?> <?= e($s['tagline1'] ?: $s['title']) ?></p>
</footer>

<a class="to-top" href="#home" aria-label="Terug naar boven"><?= icon('arrow-up', 20) ?></a>
<script src="assets/site.js?v=<?= $v ?>" defer></script>
</body>
</html>
