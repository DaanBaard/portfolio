<?php
declare(strict_types=1);
require __DIR__ . '/../inc/bootstrap.php';
require __DIR__ . '/../inc/layout.php';

$sections = sections();
$blogSection = null;
foreach ($sections as $s) {
    if ($s['layout'] === 'blog') {
        $blogSection = $s;
        break;
    }
}
$blogTitle = $blogSection['title'] ?? 'Blog';
$slug = (string) ($_GET['a'] ?? '');

/* ------------------------------------------------------------ één artikel */
if ($slug !== '') {
    $post = preg_match('/^[A-Za-z0-9-]{1,120}$/', $slug) ? post_by_slug($slug) : null;
    if (!$post) {
        http_response_code(404);
        page_start('Niet gevonden — ' . setting('header_name'), 'Dit artikel bestaat niet (meer).', '<meta name="robots" content="noindex">');
        site_header($sections, false); ?>
        <main id="inhoud" class="blog-head">
          <p class="crumb"><a href="<?= e(site_path()) ?>blog/">← <?= e($blogTitle) ?></a></p>
          <h1>404.</h1>
          <p class="blog-intro">Dit artikel bestaat niet (meer). Misschien heeft de kat erop gelegen.</p>
        </main>
        <?php page_end();
        exit;
    }

    $excerpt = $post['excerpt'] !== '' ? $post['excerpt'] : make_excerpt($post['body']);
    $coverUrl = $post['cover'] !== '' ? site_url('uploads/' . $post['cover']) : '';
    $postUrl = site_url('blog/' . rawurlencode($post['slug']));
    $modified = max($post['published_at'], $post['updated_at']);
    $posting = [
        '@type' => 'BlogPosting',
        'headline' => mb_substr($post['title'], 0, 110),
        'description' => $excerpt,
        'url' => $postUrl,
        'mainEntityOfPage' => $postUrl,
        'datePublished' => iso_date($post['published_at']),
        'dateModified' => iso_date($modified),
        'inLanguage' => 'nl-NL',
        'wordCount' => count(preg_split('/\s+/u', plain_text($post['body']), -1, PREG_SPLIT_NO_EMPTY) ?: []),
        'author' => ['@type' => 'Person', 'name' => setting('header_name'), 'url' => site_url()],
        'publisher' => ['@type' => 'Person', 'name' => setting('header_name'), 'url' => site_url()],
        'isPartOf' => ['@type' => 'Blog', 'name' => $blogTitle, 'url' => site_url('blog/')],
    ];
    if ($coverUrl) {
        $posting['image'] = $coverUrl;
    }
    $head = seo_head([
        'url' => $postUrl,
        'title' => $post['title'],
        'description' => $excerpt,
        'type' => 'article',
        'image' => $coverUrl,
        'published' => $post['published_at'],
        'modified' => $modified,
        'jsonld' => [$posting, breadcrumb_ld([
            [setting('header_name'), site_url()],
            [$blogTitle, site_url('blog/')],
            [$post['title'], $postUrl],
        ])],
    ]);

    // Vorige en volgende artikel
    $all = published_posts();
    $idx = array_search((int) $post['id'], array_map('intval', array_column($all, 'id')), true);
    $newer = $idx !== false && $idx > 0 ? $all[$idx - 1] : null;
    $older = $idx !== false && isset($all[$idx + 1]) ? $all[$idx + 1] : null;

    page_start($post['title'] . ' — ' . setting('header_name'), $excerpt, $head);
    site_header($sections, false); ?>
    <main id="inhoud">
      <article class="article">
        <header class="article-head">
          <p class="crumb"><a href="<?= e(site_path()) ?>blog/">← <?= e($blogTitle) ?></a></p>
          <p class="article-meta"><time datetime="<?= e(date('Y-m-d', strtotime($post['published_at']) ?: time())) ?>"><?= e(nl_date($post['published_at'])) ?></time> · <?= reading_minutes($post['body']) ?> min lezen</p>
          <h1><?= e($post['title']) ?></h1>
          <?php if ($post['excerpt'] !== ''): ?><p class="article-lead"><?= e($post['excerpt']) ?></p><?php endif; ?>
        </header>
        <?php if ($post['cover'] !== ''): ?>
          <figure class="article-cover"><img src="<?= e(site_path() . 'uploads/' . $post['cover']) ?>" alt="" fetchpriority="high"></figure>
        <?php endif; ?>
        <div class="prose">
          <?= render_body($post['body']) /* is bij het opslaan door clean_html() gegaan */ ?>
        </div>
      </article>
      <?php if ($older || $newer): ?>
      <nav class="article-nav" aria-label="Meer artikelen">
        <span><?php if ($older): ?><span class="mono-label">Vorige</span><br><a href="<?= e(post_url($older)) ?>"><?= e($older['title']) ?></a><?php endif; ?></span>
        <span class="article-nav-next"><?php if ($newer): ?><span class="mono-label">Volgende</span><br><a href="<?= e(post_url($newer)) ?>"><?= e($newer['title']) ?></a><?php endif; ?></span>
      </nav>
      <?php endif; ?>
    </main>
    <?php page_end();
    exit;
}

/* ------------------------------------------------------------ overzicht */
$posts = published_posts();
$blogDescription = ($blogSection['intro'] ?? '') !== '' ? $blogSection['intro'] : 'Artikelen van ' . setting('header_name');
$blogLd = [
    '@type' => 'Blog',
    'name' => $blogTitle . ' — ' . setting('header_name'),
    'description' => $blogDescription,
    'url' => site_url('blog/'),
    'inLanguage' => 'nl-NL',
    'author' => ['@type' => 'Person', 'name' => setting('header_name'), 'url' => site_url()],
    'blogPost' => array_map(fn($p) => [
        '@type' => 'BlogPosting',
        'headline' => mb_substr($p['title'], 0, 110),
        'url' => site_url('blog/' . rawurlencode($p['slug'])),
        'datePublished' => iso_date($p['published_at']),
    ], $posts),
];
page_start($blogTitle . ' — ' . setting('header_name'), $blogDescription, seo_head([
    'url' => site_url('blog/'),
    'title' => $blogTitle . ' — ' . setting('header_name'),
    'description' => $blogDescription,
    'jsonld' => [$blogLd, breadcrumb_ld([[setting('header_name'), site_url()], [$blogTitle, site_url('blog/')]])],
]));
site_header($sections, false); ?>
<main id="inhoud">
  <section class="blog-head">
    <h1><?= e($blogTitle) ?><span class="dot">.</span></h1>
    <?php if (!empty($blogSection['intro'])): ?><p class="blog-intro"><?= e($blogSection['intro']) ?></p><?php endif; ?>
    <p class="blog-rss"><a class="sec-link" href="<?= e(site_path()) ?>blog/rss.php">RSS-feed ↗</a></p>
  </section>
  <section class="blog-list">
    <?php if (!$posts): ?>
      <p class="sec-empty">Nog geen artikelen. Het eerste is onderweg.</p>
    <?php else: post_rows($posts); endif; ?>
  </section>
</main>
<?php page_end();
