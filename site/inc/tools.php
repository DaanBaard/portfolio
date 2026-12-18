<?php
/**
 * Gedeelde opbouw voor de tools onder /tools/ (Teams-groepschat, Teamslink, Positief Persona).
 * Alles draait in de browser van de bezoeker: er wordt niets naar de server gestuurd of opgeslagen.
 */
declare(strict_types=1);
require __DIR__ . '/bootstrap.php';
require __DIR__ . '/layout.php';

const TOOLS_ASSET_VERSION = 10;

/**
 * Kop van een toolpagina: gewone sitekop, kruimelpad terug naar de homepage en een grote titel.
 * $title mag eindigen op een punt; die wordt rood, net als op de homepage.
 */
function tool_start(string $path, string $pageTitle, string $description, string $title, string $intro, string $backSlug = ''): void
{
    // Strikt: alleen eigen scripts en stijlen, geen externe bronnen. Blob voor de pdf-download.
    header("Content-Security-Policy: default-src 'self'; img-src 'self' data: blob:; style-src 'self'; script-src 'self'; connect-src 'self'; object-src 'none'; frame-ancestors 'self'; form-action 'self'; base-uri 'none'");

    $base = site_path();
    page_start($pageTitle . ' — ' . setting('header_name'), $description,
        '<link rel="stylesheet" href="' . e($base) . 'assets/tools.css?v=' . TOOLS_ASSET_VERSION . '">'
        . "\n" . '<link rel="canonical" href="' . e(site_url($path)) . '">');
    site_header(sections(), false);

    $dot = str_ends_with($title, '.');
    $title = $dot ? substr($title, 0, -1) : $title;
    ?>
<main id="inhoud">
  <section class="tool-head">
    <p class="crumb"><a href="<?= e($base) ?><?= $backSlug !== '' ? '#' . e($backSlug) : '' ?>">← Alle projecten</a></p>
    <h1><?= e($title) ?><?php if ($dot): ?><span class="dot">.</span><?php endif; ?></h1>
    <p class="tool-intro"><?= e($intro) ?></p>
  </section>
<?php
}

/** @param string[] $scripts paden vanaf de site-root, bijv. 'assets/tools/teamschat.js' */
function tool_end(array $scripts): void
{
    $base = site_path();
    echo "</main>\n";
    foreach ($scripts as $src) {
        echo '<script src="' . e($base . $src) . '?v=' . TOOLS_ASSET_VERSION . '" defer></script>' . "\n";
    }
    page_end();
}
