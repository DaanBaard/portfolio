<?php
// robots.txt (via .htaccess): alles mag, behalve het beheer en de interne mappen.
require_once __DIR__ . '/includes/content.php';
$base = site_url(load_content()['site']);
header('Content-Type: text/plain; charset=utf-8');
echo "User-agent: *\n";
echo "Disallow: /admin.php\n";
echo "Disallow: /api/\n";
echo "Disallow: /data/\n";
echo "Disallow: /includes/\n";
echo "\nSitemap: {$base}sitemap.xml\n";
