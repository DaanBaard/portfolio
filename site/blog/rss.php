<?php
declare(strict_types=1);
require __DIR__ . '/../inc/bootstrap.php';

header('Content-Type: application/rss+xml; charset=utf-8');
$posts = published_posts(20);
$x = fn(string $s): string => htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8');

echo '<?xml version="1.0" encoding="UTF-8"?>', "\n";
?>
<rss version="2.0">
<channel>
  <title><?= $x(setting('header_name') . ' — Blog') ?></title>
  <link><?= $x(site_url('blog/')) ?></link>
  <description><?= $x(setting('meta_description')) ?></description>
  <language>nl-nl</language>
<?php foreach ($posts as $p): $url = site_url('blog/' . rawurlencode($p['slug'])); ?>
  <item>
    <title><?= $x($p['title']) ?></title>
    <link><?= $x($url) ?></link>
    <guid isPermaLink="true"><?= $x($url) ?></guid>
    <pubDate><?= $x(date(DATE_RSS, strtotime($p['published_at']) ?: time())) ?></pubDate>
    <description><?= $x($p['excerpt'] !== '' ? $p['excerpt'] : make_excerpt($p['body'], 300)) ?></description>
  </item>
<?php endforeach; ?>
</channel>
</rss>
