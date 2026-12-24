<?php
/**
 * robots.txt (via .htaccess: /robots.txt → robots.php), zodat het adres van de sitemap altijd klopt.
 */
declare(strict_types=1);
require __DIR__ . '/inc/bootstrap.php';

header('Content-Type: text/plain; charset=utf-8');
echo "User-agent: *\n";
echo "Disallow: " . site_path() . "beheer/\n";
echo "Disallow: " . site_path() . "tools/learning-agility/teller.php\n";
echo "Disallow: " . site_path() . "teller.php\n";
echo "\nSitemap: " . site_url('sitemap.xml') . "\n";
