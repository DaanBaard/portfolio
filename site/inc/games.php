<?php
/**
 * Games-afdeling volgt automatisch https://daanbaard.github.io/games/.
 * De lijst komt uit games.json van die site (zelfde volgorde: laatst bijgewerkt eerst),
 * wordt een uur bewaard in data/ en valt terug op de items uit het beheer als hij niet te laden is.
 */
declare(strict_types=1);

const GAMES_SITE = 'https://daanbaard.github.io/games/';
const GAMES_CACHE_SECONDS = 3600;

/** Hoort deze afdeling bij de gamesite? (op basis van de link van de afdeling) */
function is_games_section(array $section): bool
{
    $key = strtolower(rtrim(preg_replace('~^https?://(www\.)?~i', '', trim((string) $section['link_url'])) ?? '', '/'));
    return $key === 'daanbaard.github.io/games';
}

/** Items zoals de homepage ze toont, of null als games.json niet beschikbaar is. */
function games_feed_items(): ?array
{
    $games = games_feed();
    if ($games === null) {
        return null;
    }
    $items = [];
    foreach ($games as $g) {
        $slug = (string) ($g['slug'] ?? '');
        if ($slug === '' || !preg_match('/^[a-z0-9][a-z0-9-]*$/', $slug)) {
            continue;
        }
        $version = trim((string) ($g['version'] ?? ''));
        $items[] = [
            'title'       => (string) ($g['title'] ?? $slug),
            'description' => games_short_description((string) ($g['description'] ?? '')),
            'url'         => GAMES_SITE . $slug . '/',
            'tag'         => '',
            'meta'        => $version !== '' ? 'v' . $version : '',
            'image'       => '',
        ];
    }
    return $items ?: null;
}

/** Eerste stukje van de omschrijving (tot de dubbele punt of de eerste zin), hooguit ~70 tekens. */
function games_short_description(string $text): string
{
    $text = trim(preg_replace('/\s+/u', ' ', $text) ?? '');
    $first = preg_split('/[:.](\s|$)/u', $text, 2)[0] ?? $text;
    $max = 70;
    if (mb_strlen($first) <= $max) {
        return $first;
    }
    $cut = mb_substr($first, 0, $max);
    $comma = mb_strrpos($cut, ',');
    if ($comma !== false && $comma > 30) {
        return mb_substr($cut, 0, $comma);
    }
    $space = mb_strrpos($cut, ' ');
    return rtrim(mb_substr($cut, 0, $space !== false ? $space : $max), ' ,;') . '…';
}

/** Ruwe lijst uit games.json, met cache in data/. */
function games_feed(): ?array
{
    $cache = DATA_DIR . '/games-cache.json';
    $cached = is_file($cache) ? json_decode((string) @file_get_contents($cache), true) : null;
    if (is_array($cached) && filemtime($cache) > time() - GAMES_CACHE_SECONDS) {
        return $cached;
    }
    $fail = DATA_DIR . '/games-cache.fail';
    if (!is_array($cached) && is_file($fail) && filemtime($fail) > time() - 300) {
        return null; // net mislukt: niet bij elke paginaweergave opnieuw wachten
    }
    $fresh = games_fetch(GAMES_SITE . 'games.json');
    if (is_array($fresh) && array_is_list($fresh)) {
        @file_put_contents($cache, json_encode($fresh, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);
        return $fresh;
    }
    if (is_array($cached)) {
        @touch($cache, time() - GAMES_CACHE_SECONDS + 300); // over 5 minuten opnieuw proberen
        return $cached;
    }
    @touch($fail);
    return null;
}

function games_fetch(string $url): ?array
{
    $body = false;
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT        => 5,
            CURLOPT_USERAGENT      => 'portfolio-games/1.0',
        ]);
        $body = curl_exec($ch);
        if (curl_getinfo($ch, CURLINFO_RESPONSE_CODE) !== 200) {
            $body = false;
        }
        curl_close($ch);
    } elseif (ini_get('allow_url_fopen')) {
        $body = @file_get_contents($url, false, stream_context_create(['http' => ['timeout' => 5]]));
    }
    if (!is_string($body) || $body === '') {
        return null;
    }
    $data = json_decode($body, true);
    return is_array($data) ? $data : null;
}
