<?php
// Inhoud van de site: één JSON-bestand in data/content.json.
// Bestaat het nog niet, dan wordt het aangemaakt met de inhoud van de oude WordPress-site.

require_once __DIR__ . '/../config.php';

const CONTENT_FILE = DATA_DIR . '/content.json';
// Gekozen zoektermen (Daan, 20-12-2026 en 1-1-2027): docent kleding, onderwijs kleding, onderwijs shirts,
// juffen meesters kleding, juf, meester, kerstcadeau, relatiegeschenk, eindejaarscadeau, kadootje voor juf of meester.
const DEFAULT_DESCRIPTION = 'Onderwijs shirts en kadootjes voor juffen, meesters en collega\'s. Leuk als kerstcadeau, eindejaarscadeau of relatiegeschenk voor iedereen in het onderwijs.';
const DEFAULT_SEO_TITLE = 'Onderwijs kleding en cadeaus voor juf en meester | whjdsv';
const OLD_DESCRIPTIONS = [
    'Docent kleding met een knipoog: onderwijs shirts en rompertjes voor juffen, meesters en iedereen in het onderwijs, met uitspraken die je herkent uit de klas.',
    'Waar heb je dat shirt vandaan? Hier dus!',
    'Grappige t-shirts en rompertjes voor docenten en leraren, met uitspraken die iedereen in het onderwijs herkent. Uit liefde voor het onderwijs.',
];

function e($s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Tekst met witregels omzetten naar alinea's (en enkele enters naar <br>). */
function paragraphs(string $text): string
{
    $out = '';
    foreach (preg_split('/\R{2,}/', trim($text)) as $p) {
        if (trim($p) === '') continue;
        $out .= '<p>' . nl2br(e(trim($p)), false) . '</p>';
    }
    return $out;
}

function new_id(): string
{
    return bin2hex(random_bytes(6));
}

function default_content(): array
{
    $old = 'assets/oud/';
    $shop = 'https://whjdsv.myspreadshop.nl/';
    return [
        'site' => [
            'title' => 'Waar heb je dat shirt vandaan?',
            'seo_title' => '',
            'description' => DEFAULT_DESCRIPTION,
            'canonical' => '',
            'share_image' => '',
            'google_verification' => '',
            'tagline1' => 'whjdsv.nl',
            'tagline2' => 'leerklimaat verantwoord',
            'tagline3' => '100% onderwijsproof',
            'shop_url' => $shop,
            'email' => '',
            'website' => 'https://whjdsv.nl',
            'instagram' => 'https://www.instagram.com/whjdsv.nl',
        ],
        'hero' => [
            'heading' => 'Uit liefde voor het onderwijs, de beste shirts!',
            'text' => 'Een ode aan de mooiste baan van de wereld, soms makkelijk, soms onwijs moeilijk. De plek waar de mooiste vragen gesteld worden.',
            'button_text' => 'Shop nu!',
            'button_link' => $shop,
        ],
        'slides' => [
            ['id' => new_id(), 'img' => $old . '2025/05/indexfoto.avif', 'alt' => "Een voorbeeld van een shirt met daarop 'Dat staat op Brightspace'", 'caption' => "Dat staat op Brightspace! ‘k heb hem zelf ook!", 'link' => $shop],
            ['id' => new_id(), 'img' => $old . '2026/01/instafeed-10b.avif', 'alt' => 'Een rompertje voor een baby met de tekst: "Juf?"', 'caption' => '', 'link' => ''],
            ['id' => new_id(), 'img' => $old . '2026/01/instafeed-4.avif', 'alt' => 'Zonder ai gemaakt!', 'caption' => '', 'link' => $shop],
            ['id' => new_id(), 'img' => $old . '2026/01/elo.avif', 'alt' => 'Eeeeelooooo op een t-shirt', 'caption' => '', 'link' => $shop],
            ['id' => new_id(), 'img' => $old . '2026/01/instafeed-7.avif', 'alt' => 'T-shirt te koop met: Het stond niet in Magister!', 'caption' => '', 'link' => $shop],
        ],
        'shirts_section' => [
            'heading' => 'Onze meest hippe shirts van dit moment',
            'text' => 'Hip voor de klas staan is een keuze.',
        ],
        'shirts' => [
            ['id' => new_id(), 'img' => $old . '2026/01/instafeedbs.avif', 'alt' => 'Een shirt met de tekst: "Dat staat op Brightspace"', 'title' => 'Dat staat op brightspace', 'subtitle' => 'Wat moeten we lezen?', 'colors' => 'Verkrijgbaar in verschillende kleuren', 'rating' => 4, 'link' => 'https://whjdsv.myspreadshop.nl/waar+staat+dat-A67e31fba68a0d10bb7bf8893', 'visible' => true],
            ['id' => new_id(), 'img' => $old . '2026/01/krijgenwedepowerpoint.avif', 'alt' => 'Krijgen we de powerpoint?', 'title' => 'Krijgen we de powerpoint?', 'subtitle' => 'Moet ik aantekeningen maken?', 'colors' => 'Verkrijgbaar in verschillende kleuren', 'rating' => 4, 'link' => 'https://whjdsv.myspreadshop.nl/krijgen+we+ze-A67f416197abc094b347eb788', 'visible' => true],
            ['id' => new_id(), 'img' => $old . '2026/01/instafeed-12.avif', 'alt' => 'Heeft u de cijfers al?', 'title' => 'Heeft u de cijfers al?', 'subtitle' => 'Het is al 2 dagen geleden!', 'colors' => 'Verkrijgbaar in verschillende kleuren', 'rating' => 4, 'link' => 'https://whjdsv.myspreadshop.nl/heeft+u+de+cijfers+al-A67e46449da82f57f9c807ccd', 'visible' => true],
            ['id' => new_id(), 'img' => $old . '2026/01/instafeed-7.avif', 'alt' => 'Een geel shirt met de tekst: "Het stond niet in Magister!"', 'title' => 'Het stond niet in Magister!', 'subtitle' => 'Ja, dan weet ik dat toch niet', 'colors' => 'Verkrijgbaar in verschillende kleuren', 'rating' => 4, 'link' => 'https://whjdsv.myspreadshop.nl/het+stond+niet+in+magister-A67e46449da82f57f9c807cc3', 'visible' => true],
        ],
        'about' => [
            'label' => 'Over',
            'heading' => 'Uit liefde voor het onderwijs',
            'text' => 'De mooiste baan van de wereld, niet altijd makkelijk, soms pittig, soms ontroerend maar bovenal goed werk. Maar soms, heel soms, heeel heel soms worden er wat vragen naar de bekende weg gesteld en niet alleen door collega’s. Bestel nu een t-shirt met de boodschap die je mee wil geven!',
            'block1_title' => 'Over mij',
            'block1_text' => 'Naast HBO-docent ben ik ook graag bezig met ontwerpen, digitale middelen en gitaar spelen.',
            'block2_title' => 'Een klus erbij',
            'block2_text' => 'Ik doe dit voor de lol, geen gigantische onderneming met 1000en euro’s winst. Hooguit een paar euro per shirt.',
            'images' => [
                ['img' => $old . '2026/01/instafeed-5.avif', 'alt' => 'Een shirt met de tekst: "Wanhoop is ook hoop"', 'link' => $shop],
                ['img' => $old . '2026/01/aanhettypen.avif', 'alt' => 'Een shirt met de tekst: "Aan het typen"', 'link' => $shop],
                ['img' => $old . '2025/03/pinterest1-1-2.png', 'alt' => 'Een romper met de tekst: "Heeft u de cijfers al?"', 'link' => $shop],
            ],
        ],
        'gifts' => default_gifts($shop),
        'gift_ideas' => default_gift_ideas(),
        'faq' => default_faq(),
        'footer' => [
            'heading' => 'Waar heb je dat shirt vandaan?',
            'text' => 'Waar heb je dat kekke shirt vandaan? Nou hier dus!',
            'contact_heading' => 'En wel hierom',
        ],
    ];
}

/** Nieuw in v08: blok met cadeau-ideeën en veelgestelde vragen (ook voor bestaande sites). */
function default_gifts(string $shop = 'https://whjdsv.myspreadshop.nl/'): array
{
    return [
        'heading' => 'Cadeau voor juf, meester of collega',
        'text' => 'Op zoek naar een leuk kadootje voor de juf of meester, een kerstcadeau voor het team of een relatiegeschenk voor iemand in het onderwijs? Een shirt met een uitspraak die iedereen herkent uit de klas is altijd raak.',
        'button_text' => 'Bekijk alle shirts',
        'button_link' => rtrim($shop, '/') . '/all',
    ];
}

function default_gift_ideas(): array
{
    $ideas = [
        ['Eindejaarscadeau voor juf of meester', 'Een bedankje van ouders of de klas aan het eind van het schooljaar: een shirt dat de juf of meester echt gaat dragen.'],
        ['Kerstcadeau voor het team', 'Verras je collega’s met kerst met een shirt dat iedereen in de personeelskamer herkent.'],
        ['Relatiegeschenk voor het onderwijs', 'Voor directeuren, schoolleiders en managers die hun team of relaties iets persoonlijks willen geven, met humor uit het onderwijs.'],
        ['Outfit voor studiedag of teamuitje', 'Samen in hetzelfde shirt naar de studiedag, de sportdag of het teamuitje.'],
        ['Kraamcadeau voor een collega', 'Een rompertje met “Juf?” of “Heeft u de cijfers al?” voor de kleinste van een collega.'],
    ];
    return array_map(fn($x) => ['id' => new_id(), 'title' => $x[0], 'text' => $x[1]], $ideas);
}

function default_faq(): array
{
    $faq = [
        ['Waar kan ik de shirts bestellen?', 'In de webshop van whjdsv op Spreadshop (whjdsv.myspreadshop.nl). Daar kies je het model, de kleur en de maat en reken je af.'],
        ['Is een shirt een leuk cadeau voor de juf of meester?', 'Zeker. De teksten komen recht uit de klas, zoals “Het stond niet in Magister!” en “Krijgen we de powerpoint?”. Een persoonlijk kadootje voor de juf of meester, als eindejaarscadeau of gewoon tussendoor.'],
        ['Kan ik shirts bestellen voor het hele team?', 'Ja, je bestelt in de webshop gewoon meerdere shirts. Handig als kerstcadeau, relatiegeschenk of als outfit voor een studiedag of teamuitje.'],
        ['Voor wie is deze onderwijs kleding bedoeld?', 'Voor iedereen in het onderwijs: juffen, meesters, docenten, onderwijsassistenten, directeuren en managers. En met de rompertjes ook voor de allerkleinsten.'],
    ];
    return array_map(fn($x) => ['id' => new_id(), 'question' => $x[0], 'answer' => $x[1]], $faq);
}

/** Velden per onderdeel: naam => type (text, textarea, url, img, int, bool). */
function schema(): array
{
    return [
        'site' => ['title' => 'text', 'seo_title' => 'text', 'description' => 'text', 'canonical' => 'url', 'share_image' => 'img',
            'google_verification' => 'token', 'tagline1' => 'text', 'tagline2' => 'text', 'tagline3' => 'text',
            'shop_url' => 'url', 'email' => 'email', 'website' => 'url', 'instagram' => 'url'],
        'hero' => ['heading' => 'text', 'text' => 'textarea', 'button_text' => 'text', 'button_link' => 'url'],
        'slides[]' => ['id' => 'id', 'img' => 'img', 'alt' => 'text', 'caption' => 'text', 'link' => 'url'],
        'shirts_section' => ['heading' => 'text', 'text' => 'textarea'],
        'shirts[]' => ['id' => 'id', 'img' => 'img', 'alt' => 'text', 'title' => 'text', 'subtitle' => 'text', 'colors' => 'text',
            'rating' => 'int', 'link' => 'url', 'visible' => 'bool'],
        'about' => ['label' => 'text', 'heading' => 'text', 'text' => 'textarea', 'block1_title' => 'text', 'block1_text' => 'textarea',
            'block2_title' => 'text', 'block2_text' => 'textarea', 'images' => 'about_images'],
        'gifts' => ['heading' => 'text', 'text' => 'textarea', 'button_text' => 'text', 'button_link' => 'url'],
        'gift_ideas[]' => ['id' => 'id', 'title' => 'text', 'text' => 'textarea'],
        'faq[]' => ['id' => 'id', 'question' => 'text', 'answer' => 'textarea'],
        'footer' => ['heading' => 'text', 'text' => 'textarea', 'contact_heading' => 'text'],
    ];
}

function clean_value(string $type, $v)
{
    switch ($type) {
        case 'int':
            return max(0, min(5, (int)$v));
        case 'bool':
            return (bool)$v;
        case 'id':
            $v = preg_replace('/[^a-f0-9]/', '', (string)$v);
            return $v !== '' ? substr($v, 0, 24) : new_id();
        case 'url':
            $v = trim((string)$v);
            if ($v === '') return '';
            if (preg_match('~^(https?://|mailto:|#|/)~i', $v)) return mb_substr($v, 0, 1000);
            return 'https://' . mb_substr($v, 0, 1000);
        case 'email':
            $v = trim((string)$v);
            return filter_var($v, FILTER_VALIDATE_EMAIL) ? $v : '';
        case 'img':
            $v = trim((string)$v);
            if ($v === '') return '';
            if (preg_match('~^' . preg_quote(UPLOADS_URL, '~') . '/[A-Za-z0-9._-]+$~', $v)) return $v;
            if (preg_match('~^assets/oud/[0-9]{4}/[0-9]{2}/[A-Za-z0-9._-]+$~', $v)) return $v;
            if (preg_match('~^https?://~i', $v)) return mb_substr($v, 0, 1000);
            return '';
        case 'token':
            // Google-verificatiecode: plak de code of de hele <meta>-tag
            $v = (string)$v;
            if (preg_match('~content=["\']([^"\']+)~', $v, $m)) $v = $m[1];
            return substr(preg_replace('/[^A-Za-z0-9_-]/', '', $v), 0, 100);
        case 'textarea':
            return mb_substr(str_replace("\r", '', (string)$v), 0, 5000);
        default:
            return mb_substr(trim(preg_replace('/\s+/u', ' ', (string)$v)), 0, 500);
    }
}

/** Ingestuurde inhoud schoonmaken volgens het schema; onbekende velden vallen weg. */
function sanitize_content($in): array
{
    $in = is_array($in) ? $in : [];
    $out = [];
    foreach (schema() as $key => $fields) {
        $isList = str_ends_with($key, '[]');
        $name = $isList ? substr($key, 0, -2) : $key;
        $src = $in[$name] ?? [];
        if (!is_array($src)) $src = [];
        if ($isList) {
            $out[$name] = [];
            foreach (array_slice(array_values($src), 0, 200) as $row) {
                if (!is_array($row)) continue;
                $clean = [];
                foreach ($fields as $f => $t) $clean[$f] = clean_value($t, $row[$f] ?? ($t === 'bool' ? true : ''));
                $out[$name][] = $clean;
            }
        } else {
            $out[$name] = [];
            foreach ($fields as $f => $t) {
                if ($t === 'about_images') {
                    $imgs = [];
                    for ($i = 0; $i < 3; $i++) {
                        $r = is_array($src[$f][$i] ?? null) ? $src[$f][$i] : [];
                        $imgs[] = ['img' => clean_value('img', $r['img'] ?? ''), 'alt' => clean_value('text', $r['alt'] ?? ''), 'link' => clean_value('url', $r['link'] ?? '')];
                    }
                    $out[$name][$f] = $imgs;
                } else {
                    $out[$name][$f] = clean_value($t, $src[$f] ?? '');
                }
            }
        }
    }
    return $out;
}

/**
 * Zorg dat data/ en uploads/ bestaan en afgeschermd zijn, ook als een
 * publicatie die mappen overslaat (zoals de gedeelde subdomeinen-workflow).
 */
function ensure_dirs(): void
{
    static $done = false;
    if ($done) return;
    $done = true;
    $files = [
        DATA_DIR . '/.htaccess' => "Require all denied\n",
        DATA_DIR . '/index.php' => "<?php http_response_code(403);\n",
        UPLOADS_DIR . '/.htaccess' => "# Geen scripts uitvoeren in de uploadmap\n<FilesMatch \"\\.(php|phtml|php\\d|phar|pl|py|cgi|sh)$\">\n  Require all denied\n</FilesMatch>\nOptions -Indexes\n",
        UPLOADS_DIR . '/index.php' => "<?php http_response_code(403);\n",
    ];
    foreach ($files as $f => $body) {
        if (!is_dir(dirname($f))) @mkdir(dirname($f), 0755, true);
        if (!is_file($f)) @file_put_contents($f, $body);
    }
}

function load_content(): array
{
    ensure_dirs();
    if (!is_file(CONTENT_FILE)) {
        $c = default_content();
        save_content($c);
        return $c;
    }
    $data = json_decode((string)file_get_contents(CONTENT_FILE), true);
    if (!is_array($data)) {
        // Kapot bestand: niet overschrijven, wel de site laten draaien.
        error_log('whjdsv: data/content.json is ongeldig');
        return default_content();
    }
    $c = sanitize_content($data);
    $changed = false;
    // Onderdelen die er in een oudere versie nog niet waren, krijgen de standaardinhoud.
    foreach (['gifts' => fn() => default_gifts($c['site']['shop_url'] ?: 'https://whjdsv.myspreadshop.nl/'), 'gift_ideas' => 'default_gift_ideas', 'faq' => 'default_faq'] as $k => $make) {
        if (!array_key_exists($k, $data)) {
            $c[$k] = $make();
            $changed = true;
        }
    }
    $changed = fix_shop_links($c) || $changed;
    $changed = fix_old_images($c) || $changed;
    // De oude omschrijving van WordPress was te kort voor Google: eenmalig vervangen.
    if (in_array($c['site']['description'], OLD_DESCRIPTIONS, true)) {
        $c['site']['description'] = DEFAULT_DESCRIPTION;
        $changed = true;
    }
    // Daan wil zijn e-mailadres niet meer op de site (20-12-2026): eenmalig weghalen.
    $flag = DATA_DIR . '/.email-verwijderd';
    if (!is_file($flag)) {
        if ($c['site']['email'] === 'info@whjdsv.nl') {
            $c['site']['email'] = '';
            $changed = true;
        }
        @file_put_contents($flag, date('c'));
    }
    if ($changed) save_content($c);
    return $c;
}

/**
 * De foto's van de oude WordPress-site staan nu in assets/oud/ (zelfde mappen als
 * wp-content/uploads). Verwijzingen naar whjdsv.nl worden eenmalig omgezet, omdat
 * de hosting bezoekers van whjdsv.nl eerst een controlescherm toont.
 */
function fix_old_images(array &$c): bool
{
    $changed = false;
    $fix = function (string $img) use (&$changed): string {
        if (preg_match('~^https?://(www\.)?whjdsv\.nl/wp-content/uploads/([0-9]{4}/[0-9]{2}/[A-Za-z0-9._-]+)$~i', $img, $m)
            && is_file(__DIR__ . '/../assets/oud/' . $m[2])) {
            $changed = true;
            return 'assets/oud/' . $m[2];
        }
        return $img;
    };
    foreach ($c['slides'] as &$x) $x['img'] = $fix($x['img']);
    unset($x);
    foreach ($c['shirts'] as &$x) {
        $x['img'] = $fix($x['img']);
        // Het Magister-shirt toonde op de oude site het Juf?-rompertje
        if (stripos($x['title'], 'magister') !== false && $x['img'] === 'assets/oud/2026/01/instafeed-10b.avif') {
            $x['img'] = 'assets/oud/2026/01/instafeed-7.avif';
            $x['alt'] = 'Een geel shirt met de tekst: "Het stond niet in Magister!"';
            $changed = true;
        }
    }
    unset($x);
    foreach ($c['about']['images'] as &$x) $x['img'] = $fix($x['img']);
    unset($x);
    $c['site']['share_image'] = $fix($c['site']['share_image']);
    return $changed;
}

/**
 * Spreadshop gebruikt geen links meer als /naam?idea=ID maar /naam-AID.
 * Zet oude links (uit de WordPress-site) eenmalig om, zodat ze weer werken.
 */
function fix_shop_links(array &$c): bool
{
    $changed = false;
    $fix = function (string $url, string $title = '') use (&$changed): string {
        $new = preg_replace('~^(https://whjdsv\.myspreadshop\.nl/)([^/?#]+)\?idea=([0-9a-f]{24})$~i', '$1$2-A$3', $url);
        // Op de oude site linkte "Het stond niet in Magister!" naar het Juf?-rompertje
        if (str_starts_with($url, 'https://whjdsv.myspreadshop.nl/juf-A67e46449dd2a87164e291bd4?') && stripos($title, 'magister') !== false) {
            $new = 'https://whjdsv.myspreadshop.nl/het+stond+niet+in+magister-A67e46449da82f57f9c807cc3';
        }
        if ($new !== $url) $changed = true;
        return $new;
    };
    foreach ($c['shirts'] as &$x) $x['link'] = $fix($x['link'], $x['title']);
    unset($x);
    foreach ($c['slides'] as &$x) $x['link'] = $fix($x['link']);
    unset($x);
    foreach ($c['about']['images'] as &$x) $x['link'] = $fix($x['link']);
    unset($x);
    $c['hero']['button_link'] = $fix($c['hero']['button_link']);
    return $changed;
}

function save_content(array $c): bool
{
    if (!is_dir(DATA_DIR)) mkdir(DATA_DIR, 0755, true);
    // Vorige versie bewaren als vangnet
    if (is_file(CONTENT_FILE)) @copy(CONTENT_FILE, DATA_DIR . '/content.vorige.json');
    $json = json_encode($c, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $tmp = CONTENT_FILE . '.' . bin2hex(random_bytes(4)) . '.tmp';
    if (file_put_contents($tmp, $json, LOCK_EX) === false) return false;
    return rename($tmp, CONTENT_FILE);
}

/** Het adres van de site (canonical), met / aan het eind. */
function site_url(array $site): string
{
    $u = trim($site['canonical'] ?? '');
    if ($u === '') {
        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
        $host = preg_replace('/[^A-Za-z0-9.:-]/', '', $_SERVER['HTTP_HOST'] ?? 'localhost');
        $dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
        $u = ($https ? 'https' : 'http') . '://' . $host . $dir;
    }
    return rtrim($u, '/') . '/';
}

/** Maak van een afbeeldingspad (uploads/..) een volledige URL. */
function abs_url(string $path, string $base): string
{
    if ($path === '' || preg_match('~^https?://~i', $path)) return $path;
    return $base . ltrim($path, '/');
}

/**
 * Staat er een vast adres (canonical) ingevuld, dan gaan bezoekers op een ander adres
 * (het subdomein, waarhebjedatshirtvandaan.nl, www.) met een permanente doorverwijzing (301)
 * daarheen. Een kortlevend cookie voorkomt een eindeloze lus als het vaste adres zelf
 * nog terugverwijst naar dit adres.
 */
function redirect_to_canonical(array $site): void
{
    $canon = trim($site['canonical'] ?? '');
    if ($canon === '' || PHP_SAPI === 'cli' || !in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['GET', 'HEAD'], true)) return;
    $want = strtolower((string)parse_url($canon, PHP_URL_HOST));
    $host = strtolower(preg_replace('/:\d+$/', '', $_SERVER['HTTP_HOST'] ?? ''));
    if ($want === '' || $host === '' || $host === $want || preg_match('/^(localhost|127\.0\.0\.1)$/', $host)) return;
    if (!empty($_COOKIE['whjdsv_doorverwezen'])) return; // lus: niet nog eens doorsturen
    setcookie('whjdsv_doorverwezen', '1', ['expires' => time() + 60, 'path' => '/', 'samesite' => 'Lax']);
    $uri = $_SERVER['REQUEST_URI'] ?? '/';
    $dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
    if ($dir !== '' && str_starts_with($uri, $dir)) $uri = substr($uri, strlen($dir));
    header('Location: ' . rtrim($canon, '/') . '/' . ltrim($uri, '/'), true, 301);
    exit;
}
