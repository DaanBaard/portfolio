<?php
/**
 * sitemap.xml voor zoekmachines (via .htaccess: /sitemap.xml → sitemap.php).
 * Bevat de homepage, het blogoverzicht, alle gepubliceerde artikelen en de tools onder /tools/.
 */
declare(strict_types=1);
require __DIR__ . '/inc/bootstrap.php';

header('Content-Type: application/xml; charset=utf-8');
$x = fn(string $s): string => htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
$posts = published_posts();
$latest = $posts ? max(array_map(fn($p) => max($p['published_at'], $p['updated_at']), $posts)) : null;

$urls = [[site_url(), $latest], [site_url('blog/'), $latest]];
foreach ($posts as $p) {
    $urls[] = [site_url('blog/' . rawurlencode($p['slug'])), max($p['published_at'], $p['updated_at'])];
}
foreach (glob(__DIR__ . '/tools/*/index.php') ?: [] as $file) {
    $urls[] = [site_url('tools/' . basename(dirname($file)) . '/'), null];
}

echo '<?xml version="1.0" encoding="UTF-8"?>', "\n";
?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
<?php foreach ($urls as [$loc, $mod]): ?>
  <url>
    <loc><?= $x($loc) ?></loc>
<?php if ($mod): ?>
    <lastmod><?= $x(date('c', strtotime($mod) ?: time())) ?></lastmod>
<?php endif; ?>
  </url>
<?php endforeach; ?>
</urlset>
