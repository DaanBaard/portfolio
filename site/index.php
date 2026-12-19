<?php
declare(strict_types=1);
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/games.php';

$sections = sections();

// Kop: regels uit de instelling, een punt aan het eind wordt rood.
$heroRaw = rtrim(setting('hero_title', 'Daan van Veen.'));
$heroDot = str_ends_with($heroRaw, '.');
if ($heroDot) {
    $heroRaw = substr($heroRaw, 0, -1);
}
$heroLines = array_map('e', preg_split('/\R/', $heroRaw) ?: []);

require __DIR__ . '/inc/layout.php';
$person = person_ld();
$seo = seo_head([
    'url' => site_url(),
    'title' => setting('site_title'),
    'description' => setting('meta_description'),
    'jsonld' => [
        ['@type' => 'WebSite', '@id' => site_url('#site'), 'url' => site_url(), 'name' => setting('site_title'),
         'inLanguage' => 'nl-NL', 'publisher' => ['@id' => $person['@id']]],
        ['@type' => 'ProfilePage', '@id' => site_url(), 'url' => site_url(), 'name' => setting('site_title'),
         'description' => setting('meta_description'), 'inLanguage' => 'nl-NL',
         'isPartOf' => ['@id' => site_url('#site')], 'mainEntity' => $person],
    ],
]);
page_start(setting('site_title'), setting('meta_description'), $seo);
site_header($sections);
?>

<section class="hero">
  <h1><?= implode('<br>', $heroLines) ?><?php if ($heroDot): ?><span class="dot">.</span><?php endif; ?></h1>
  <div class="hero-block" aria-hidden="true"></div>
  <p class="hero-text"><?= e(setting('hero_text')) ?></p>
</section>

<main id="inhoud">
<?php foreach ($sections as $i => $s):
    $items = items_for((int) $s['id']);
    if (is_games_section($s)) {
        $items = games_feed_items() ?? $items;
    }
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

  <?php if ($s['layout'] === 'blog'): $posts = published_posts(BLOG_HOME_COUNT); ?>
    <div class="sec-body">
      <?php if (!$posts): ?>
        <p class="sec-empty">Nog geen artikelen. Het eerste is onderweg.</p>
      <?php else: post_rows($posts); endif; ?>
    </div>

  <?php elseif (!$items): ?>
    <p class="sec-empty">Hier komt binnenkort iets. Echt.</p>

  <?php elseif ($s['layout'] === 'tegels'): ?>
    <div class="tiles">
      <?php foreach ($items as $it): $url = safe_url($it['url']); $tag = $url !== '' ? 'a' : 'div'; ?>
        <<?= $tag ?> class="tile"<?= $url !== '' ? ' href="' . e($url) . '"' : '' ?>>
          <?php if ($it['image'] !== ''): ?><img src="uploads/<?= e($it['image']) ?>" alt="" loading="lazy" decoding="async"><?php endif; ?>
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
          <?php if ($it['image'] !== ''): ?><img src="uploads/<?= e($it['image']) ?>" alt="" loading="lazy" decoding="async"><?php endif; ?>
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

<?php page_end();
