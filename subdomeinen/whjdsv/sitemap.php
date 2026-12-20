<?php
// sitemap.xml (via .htaccess): de site is één pagina, met de foto's erbij.
require_once __DIR__ . '/includes/content.php';
$c = load_content();
$base = site_url($c['site']);
$mtime = @filemtime(CONTENT_FILE) ?: time();
$imgs = [];
foreach (array_merge($c['slides'], array_filter($c['shirts'], fn($x) => $x['visible']), $c['about']['images']) as $x) {
    if (($x['img'] ?? '') !== '') $imgs[abs_url($x['img'], $base)] = true;
}
header('Content-Type: application/xml; charset=utf-8');
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">' . "\n";
echo "  <url>\n    <loc>" . e($base) . "</loc>\n    <lastmod>" . date('Y-m-d', $mtime) . "</lastmod>\n";
foreach (array_keys($imgs) as $u) echo "    <image:image><image:loc>" . e($u) . "</image:loc></image:image>\n";
echo "  </url>\n</urlset>\n";
