<?php
/**
 * Portfolio Daan van Veen — gedeelde basis: database, instellingen, helpers.
 * Opslag: één SQLite-bestand in /data, dat bij het eerste bezoek automatisch
 * wordt aangemaakt en gevuld met de startinhoud.
 */
declare(strict_types=1);

const APP_VERSION = 'portfoliov15';
define('APP_ROOT', dirname(__DIR__));
define('DATA_DIR', APP_ROOT . '/data');
define('UPLOAD_DIR', APP_ROOT . '/uploads');
const MAX_UPLOAD_BYTES = 5 * 1024 * 1024;
const LAYOUTS = [
    'lijst'   => 'Lijst (titel · omschrijving · extra)',
    'tegels'  => 'Tegels (twee kolommen, met domeinnaam)',
    'blokken' => 'Blokken (label boven de titel)',
    'blog'    => 'Blog (laatste artikelen, automatisch)',
];
const BLOG_HOME_COUNT = 5;   // aantal artikelen in de blogafdeling op de homepage

mb_internal_encoding('UTF-8');
date_default_timezone_set('Europe/Amsterdam');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');

/* ---------------------------------------------------------------- database */

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    if (!extension_loaded('pdo_sqlite')) {
        fail('De PHP-extensie pdo_sqlite staat uit op deze server. Zet hem aan in het hostingpaneel (meestal onder PHP-instellingen).');
    }
    if (!is_dir(DATA_DIR) && !@mkdir(DATA_DIR, 0755, true)) {
        fail('Kan de map /data niet aanmaken. Geef de webserver schrijfrechten op de map van de site.');
    }
    if (!is_writable(DATA_DIR)) {
        fail('De map /data is niet schrijfbaar. Zet de rechten op 755 (of 775) via je FTP-programma of hostingpaneel.');
    }
    $file  = DATA_DIR . '/portfolio.sqlite';
    $isNew = !is_file($file);
    $pdo = new PDO('sqlite:' . $file, null, null, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec('PRAGMA foreign_keys = ON');
    $pdo->exec('PRAGMA busy_timeout = 3000');
    migrate($pdo);
    if ($isNew) {
        seed($pdo);
    }
    return $pdo;
}

function migrate(PDO $pdo): void
{
    $pdo->exec(<<<SQL
CREATE TABLE IF NOT EXISTS sections (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    slug        TEXT NOT NULL UNIQUE,
    title       TEXT NOT NULL,
    intro       TEXT NOT NULL DEFAULT '',
    link_url    TEXT NOT NULL DEFAULT '',
    link_label  TEXT NOT NULL DEFAULT '',
    layout      TEXT NOT NULL DEFAULT 'lijst',
    red_number  INTEGER NOT NULL DEFAULT 0,
    sort        INTEGER NOT NULL DEFAULT 0,
    visible     INTEGER NOT NULL DEFAULT 1
);
CREATE TABLE IF NOT EXISTS items (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    section_id  INTEGER NOT NULL REFERENCES sections(id) ON DELETE CASCADE,
    title       TEXT NOT NULL,
    description TEXT NOT NULL DEFAULT '',
    url         TEXT NOT NULL DEFAULT '',
    tag         TEXT NOT NULL DEFAULT '',
    meta        TEXT NOT NULL DEFAULT '',
    image       TEXT NOT NULL DEFAULT '',
    sort        INTEGER NOT NULL DEFAULT 0,
    visible     INTEGER NOT NULL DEFAULT 1,
    updated_at  TEXT NOT NULL DEFAULT (datetime('now'))
);
CREATE INDEX IF NOT EXISTS idx_items_section ON items(section_id, sort);
CREATE TABLE IF NOT EXISTS settings (
    key   TEXT PRIMARY KEY,
    value TEXT NOT NULL DEFAULT ''
);
CREATE TABLE IF NOT EXISTS posts (
    id           INTEGER PRIMARY KEY AUTOINCREMENT,
    slug         TEXT NOT NULL UNIQUE,
    title        TEXT NOT NULL,
    excerpt      TEXT NOT NULL DEFAULT '',
    body         TEXT NOT NULL DEFAULT '',
    cover        TEXT NOT NULL DEFAULT '',
    status       TEXT NOT NULL DEFAULT 'concept',
    published_at TEXT NOT NULL DEFAULT (datetime('now', 'localtime')),
    created_at   TEXT NOT NULL DEFAULT (datetime('now', 'localtime')),
    updated_at   TEXT NOT NULL DEFAULT (datetime('now', 'localtime'))
);
CREATE INDEX IF NOT EXISTS idx_posts_pub ON posts(status, published_at);
CREATE TABLE IF NOT EXISTS login_attempts (
    ip       TEXT PRIMARY KEY,
    attempts INTEGER NOT NULL DEFAULT 0,
    last_at  INTEGER NOT NULL DEFAULT 0
);
SQL);

    // portfoliov04: blogafdeling toevoegen aan bestaande installaties (één keer).
    $done = $pdo->query("SELECT value FROM settings WHERE key = 'migration_blog'")->fetchColumn();
    $hasSections = (int) $pdo->query('SELECT COUNT(*) FROM sections')->fetchColumn() > 0;
    if ($done === false && $hasSections) {
        $exists = $pdo->query("SELECT COUNT(*) FROM sections WHERE slug = 'blog'")->fetchColumn();
        if (!(int) $exists) {
            $sort = (int) $pdo->query('SELECT COALESCE(MAX(sort), 0) FROM sections')->fetchColumn() + 10;
            $pdo->prepare('INSERT INTO sections(slug, title, intro, link_url, link_label, layout, red_number, sort) VALUES(?,?,?,?,?,?,?,?)')
                ->execute(['blog', 'Blog', BLOG_INTRO, 'blog/', 'Alle artikelen', 'blog', 0, $sort]);
        }
        $pdo->exec("INSERT OR REPLACE INTO settings(key, value) VALUES('migration_blog', '1')");
    }

    // portfoliov05: de Teams-tools en Positief Persona staan nu op de eigen site (map /tools/).
    // Items die nog naar de oude externe adressen linken, gaan één keer om naar het interne adres.
    $done = $pdo->query("SELECT value FROM settings WHERE key = 'migration_tools'")->fetchColumn();
    if ($done === false && $hasSections) {
        $st = $pdo->prepare('UPDATE items SET url = ?, updated_at = datetime(\'now\') WHERE id = ?');
        foreach ($pdo->query('SELECT id, url FROM items')->fetchAll() as $it) {
            $new = internal_tool_url((string) $it['url']);
            if ($new !== null) {
                $st->execute([$new, $it['id']]);
            }
        }
        $pdo->exec("INSERT OR REPLACE INTO settings(key, value) VALUES('migration_tools', '1')");
    }

    // portfoliov07: Learning Agility Scan als item onder Onderwijs (één keer; daarna beheer je het zelf).
    $done = $pdo->query("SELECT value FROM settings WHERE key = 'migration_learning_agility'")->fetchColumn();
    if ($done === false && $hasSections) {
        $sid = $pdo->query("SELECT id FROM sections WHERE slug = 'onderwijs'")->fetchColumn();
        if ($sid !== false) {
            $st = $pdo->prepare('SELECT COUNT(*) FROM items WHERE url = ?');
            $st->execute([LEARNING_AGILITY_ITEM[2]]);
            if (!(int) $st->fetchColumn()) {
                $st = $pdo->prepare('SELECT COALESCE(MAX(sort), 0) + 10 FROM items WHERE section_id = ?');
                $st->execute([(int) $sid]);
                $sort = (int) $st->fetchColumn();
                [$t, $d, $u, $tag, $meta] = LEARNING_AGILITY_ITEM;
                $pdo->prepare('INSERT INTO items(section_id, title, description, url, tag, meta, sort) VALUES(?,?,?,?,?,?,?)')
                    ->execute([(int) $sid, $t, $d, $u, $tag, $meta, $sort]);
            }
        }
        $pdo->exec("INSERT OR REPLACE INTO settings(key, value) VALUES('migration_learning_agility', '1')");
    }

    // portfoliov15: de bezoekersteller begint op VISITOR_START (één keer; daarna telt hij gewoon door).
    $done = $pdo->query("SELECT value FROM settings WHERE key = 'migration_visitor_start'")->fetchColumn();
    if ($done === false) {
        $pdo->exec('BEGIN IMMEDIATE');
        // Bij gelijktijdige bezoeken zet alleen het eerste verzoek de beginstand.
        if ($pdo->exec("INSERT OR IGNORE INTO settings(key, value) VALUES('migration_visitor_start', '1')") === 1) {
            $pdo->prepare('INSERT OR REPLACE INTO settings(key, value) VALUES(?, ?)')
                ->execute([VISITOR_COUNTER_KEY, (string) VISITOR_START]);
        }
        $pdo->exec('COMMIT');
    }
}

/** Oude externe adressen van de tools → het pad op deze site, of null als het geen tool-adres is. */
function internal_tool_url(string $url): ?string
{
    $key = strtolower(rtrim(preg_replace('~^https?://(www\.)?~i', '', trim($url)) ?? '', '/'));
    return TOOL_URL_MAP[$key] ?? null;
}

const TOOL_URL_MAP = [
    'whjdsv.nl/teamschat'                                    => 'tools/teamschat/',
    'whjdsv.nl/teamschat/index.html'                         => 'tools/teamschat/',
    'whjdsv.nl/teamslink'                                    => 'tools/teamslink/',
    'whjdsv.nl/teamslink/index.html'                         => 'tools/teamslink/',
    'onderwijs.whjdsv.nl/uploads/positief-persona-formulier.html' => 'tools/positief-persona/',
];

const LEARNING_AGILITY_ITEM = ['Learning Agility Scan', 'Interactieve scan leerverandervermogen: 25 stellingen, met direct je score op Mental, People, Change en Results agility.', 'tools/learning-agility/', 'Materiaal', ''];

/** Learning Agility Scan: versie van de tool en sleutel van de teller in de tabel settings. */
const LA_VERSION = '0.2';
const LA_COUNTER_KEY = 'learning_agility_count';

function la_count(): int
{
    $v = db()->query("SELECT value FROM settings WHERE key = '" . LA_COUNTER_KEY . "'")->fetchColumn();
    return $v === false ? 0 : (int) $v;
}

/** Bezoekersteller in de voet: sleutel in de tabel settings. */
const VISITOR_COUNTER_KEY = 'visitor_count';
const VISITOR_START = 323451;

function visitor_count(): int
{
    $st = db()->prepare('SELECT value FROM settings WHERE key = ?');
    $st->execute([VISITOR_COUNTER_KEY]);
    return (int) $st->fetchColumn();
}

function count_visit(): void
{
    db()->prepare("INSERT INTO settings(key, value) VALUES(?, '1')
                   ON CONFLICT(key) DO UPDATE SET value = CAST(value AS INTEGER) + 1")
        ->execute([VISITOR_COUNTER_KEY]);
}

const BLOG_INTRO = 'Artikelen over onderwijs, bouwen en wat er verder in me opkomt.';

function seed(PDO $pdo): void
{
    $settings = [
        'site_title'       => 'Daan van Veen — Portfolio',
        'meta_description' => 'Portfolio van Daan van Veen: hbo-docent pedagogiek en maker van games, apps en websites.',
        'header_name'      => 'Daan van Veen',
        'header_sub'       => 'Portfolio — 21e eeuw',
        'hero_title'       => "Daan\nvan Veen.",
        'hero_text'        => 'Hbo-docent pedagogiek. Maker van games, apps en websites. Vader. Mountainbiker. Gitarist. Man van. Kat.',
        'footer_text'      => 'Gezet in Inter Tight en IBM Plex Mono. Uitgelijnd op 12 kolommen. Metal stond aan.',
        'footer_links'     => 'LinkedIn | https://www.linkedin.com/in/daan-van-veen-67892127/',
        'show_admin_link'  => '1',
        'migration_blog'   => '1',
        'migration_tools'  => '1',
        'migration_learning_agility' => '1',
        'admin_hash'       => '',
        // Eenmalige code om het beheerwachtwoord in te stellen. Staat ook in data/INSTALLATIECODE.txt
        // (alleen via FTP of het hostingpaneel te lezen), zodat niemand anders je beheer kan claimen.
        'setup_code'       => strtoupper(bin2hex(random_bytes(4))),
    ];
    $st = $pdo->prepare('INSERT OR IGNORE INTO settings(key, value) VALUES(?, ?)');
    foreach ($settings as $k => $v) {
        $st->execute([$k, $v]);
    }
    @file_put_contents(
        DATA_DIR . '/INSTALLATIECODE.txt',
        "Installatiecode voor het beheer: {$settings['setup_code']}\n\n"
        . "Vul deze code in op /beheer/ samen met je nieuwe wachtwoord.\n"
        . "Daarna wordt dit bestand automatisch verwijderd.\n"
    );

    $g = 'https://daanbaard.github.io/games/';
    $sections = [
        ['games', 'Games', 'Browsergames, direct speelbaar, ook op mobiel.', $g, 'daanbaard.github.io/games', 'lijst', 0, [
            ['Jungle Skirmish', 'RTS, apen tegen insecten', $g . 'jungle-skirmish/', '', 'v1.4'],
            ['Prismaticz', 'Lichtpuzzel, 71 levels', $g . 'prismaticz/', '', 'v29'],
            ['Sprout Squad', 'Survivor-actie in de tuin', $g . 'sprout-squad/', '', 'v0.4'],
            ['PLONK!', 'Physics-puzzel', $g . 'plonk/', '', 'v1.3'],
            ['Hamsterbal', 'Platformer, zes eindbazen', $g . 'hamsterbal/', '', 'v41'],
            ['Tumblerz', 'Arcade-puzzel', $g . 'tumblerz/', '', 'v1.3.2'],
        ]],
        ['apps', 'Apps', '', 'https://daanbaard.github.io/apps/', 'daanbaard.github.io/apps', 'lijst', 0, [
            ['Vergaderkostenteller', 'Toont live wat een vergadering kost. Ontworpen voor het moment waarop iemand "even rondje langs de velden" zegt.', 'https://daanbaard.github.io/apps/vergaderkosten/', '', ''],
            ['Teamsgenerator', 'Een Teams-groepschat met de hele klas in één keer.', 'tools/teamschat/', '', ''],
            ['Teamslink', 'Deeplink naar de planningsassistent', 'tools/teamslink/', '', ''],
        ]],
        ['sites', 'Sites', 'Websites die live staan en echte bezoekers hebben.', '', '', 'tegels', 1, [
            ['Het Talentpunt', 'Coaching bij hoogbegaafdheid, Alkmaar en Heerhugowaard', 'https://hettalentpunt.nl/', '', ''],
            ['BurnToDrink', 'Strava-koppeling: verbrande biertjes per training', 'https://burntodrink.com/', '', ''],
            ['Gitaarwinkels', 'Bijna alle gitaarwinkels van Nederland', 'https://gitaarwinkels.com/', '', ''],
            ['Waar heb je dat shirt vandaan?', 'Shirts voor en door onderwijsmensen', 'https://whjdsv.nl/', '', ''],
        ]],
        ['onderwijs', 'Onderwijs', 'Een overzicht van de lessen, workshops en materialen die ik verzorg.', '', '', 'blokken', 0, [
            ['Positief Persona Pedagogiek', 'Interactief formulier waarmee leerlingen hun positieve persona invullen en het resultaat als pdf naar hun docent mailen.', 'tools/positief-persona/', 'Materiaal', ''],
            LEARNING_AGILITY_ITEM,
        ]],
        ['overig', 'Overig', 'Tools die ik zelf nodig had.', '', '', 'lijst', 0, [
            ['Loof Notes', 'Eigen notitie-app in Keep-stijl', 'https://notes.gitaarwinkels.com/', '', ''],
            ['Teams groep generator', 'Groepschat met veel mensen tegelijk', 'tools/teamschat/', '', ''],
        ]],
        ['blog', 'Blog', BLOG_INTRO, 'blog/', 'Alle artikelen', 'blog', 0, []],
    ];

    $insS = $pdo->prepare('INSERT INTO sections(slug, title, intro, link_url, link_label, layout, red_number, sort) VALUES(?,?,?,?,?,?,?,?)');
    $insI = $pdo->prepare('INSERT INTO items(section_id, title, description, url, tag, meta, sort) VALUES(?,?,?,?,?,?,?)');
    foreach ($sections as $i => [$slug, $title, $intro, $url, $label, $layout, $red, $items]) {
        $insS->execute([$slug, $title, $intro, $url, $label, $layout, $red, ($i + 1) * 10]);
        $sid = (int) $pdo->lastInsertId();
        foreach ($items as $j => [$t, $d, $u, $tag, $meta]) {
            $insI->execute([$sid, $t, $d, $u, $tag, $meta, ($j + 1) * 10]);
        }
    }
}

/* ------------------------------------------------------------- instellingen */

function settings(bool $fresh = false): array
{
    static $cache = null;
    if ($cache === null || $fresh) {
        $cache = [];
        foreach (db()->query('SELECT key, value FROM settings') as $r) {
            $cache[$r['key']] = $r['value'];
        }
    }
    return $cache;
}

function setting(string $key, string $default = ''): string
{
    return settings()[$key] ?? $default;
}

function save_setting(string $key, string $value): void
{
    db()->prepare('INSERT INTO settings(key, value) VALUES(?, ?) ON CONFLICT(key) DO UPDATE SET value = excluded.value')
        ->execute([$key, $value]);
}

/* ------------------------------------------------------------------ helpers */

function fail(string $message): never
{
    http_response_code(500);
    header('Content-Type: text/plain; charset=utf-8');
    exit($message);
}

function e(?string $s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Alleen http(s)-links en paden op de eigen site; niets als javascript: of data:. */
function safe_url(string $url): string
{
    $url = trim($url);
    if ($url === '') {
        return '';
    }
    if (preg_match('~^https?://[^\s]+$~i', $url) || preg_match('~^(/(?!/)|\./|#)[^\s]*$~', $url)) {
        return $url;
    }
    // "voorbeeld.nl/pad" zonder protocol: maak er https van.
    if (preg_match('~^[a-z0-9][a-z0-9.-]*\.[a-z]{2,}(/[^\s]*)?$~i', $url)) {
        return 'https://' . $url;
    }
    // Relatief pad op de eigen site, zoals "blog/".
    if (preg_match('~^[a-z0-9][a-z0-9_/-]*/?(\?[^\s:]*)?$~i', $url)) {
        return $url;
    }
    return '';
}

function url_host(string $url): string
{
    $host = (string) parse_url($url, PHP_URL_HOST);
    return preg_replace('/^www\./i', '', $host) ?? '';
}

function is_external(string $url): bool
{
    return (bool) preg_match('~^https?://~i', $url);
}

function slugify(string $s): string
{
    $s = mb_strtolower(trim($s));
    $s = strtr($s, ['à' => 'a', 'á' => 'a', 'ä' => 'a', 'è' => 'e', 'é' => 'e', 'ë' => 'e', 'ê' => 'e',
        'ï' => 'i', 'í' => 'i', 'ö' => 'o', 'ó' => 'o', 'ü' => 'u', 'ú' => 'u', 'ç' => 'c', 'ñ' => 'n']);
    $s = preg_replace('/[^a-z0-9]+/', '-', $s) ?? '';
    return trim($s, '-') ?: 'afdeling';
}

/** "label | url" per regel → [['label' => …, 'url' => …], …] */
function parse_links(string $raw): array
{
    $out = [];
    foreach (preg_split('/\R/', $raw) ?: [] as $line) {
        if (!str_contains($line, '|')) {
            continue;
        }
        [$label, $url] = array_map('trim', explode('|', $line, 2));
        $url = safe_url($url);
        if ($label !== '' && $url !== '') {
            $out[] = ['label' => $label, 'url' => $url];
        }
    }
    return $out;
}

function sections(bool $onlyVisible = true): array
{
    $sql = 'SELECT * FROM sections' . ($onlyVisible ? ' WHERE visible = 1' : '') . ' ORDER BY sort, id';
    return db()->query($sql)->fetchAll();
}

function section(int $id): ?array
{
    $st = db()->prepare('SELECT * FROM sections WHERE id = ?');
    $st->execute([$id]);
    return $st->fetch() ?: null;
}

function items_for(int $sectionId, bool $onlyVisible = true): array
{
    $sql = 'SELECT * FROM items WHERE section_id = ?' . ($onlyVisible ? ' AND visible = 1' : '') . ' ORDER BY sort, id';
    $st = db()->prepare($sql);
    $st->execute([$sectionId]);
    return $st->fetchAll();
}

function item(int $id): ?array
{
    $st = db()->prepare('SELECT * FROM items WHERE id = ?');
    $st->execute([$id]);
    return $st->fetch() ?: null;
}

function next_sort(string $table, ?int $sectionId = null): int
{
    if ($table === 'items') {
        $st = db()->prepare('SELECT COALESCE(MAX(sort), 0) FROM items WHERE section_id = ?');
        $st->execute([$sectionId]);
    } else {
        $st = db()->query('SELECT COALESCE(MAX(sort), 0) FROM sections');
    }
    return (int) $st->fetchColumn() + 10;
}

/* --------------------------------------------------------------------- blog */

/** Pad van de site-root zoals de browser hem ziet, altijd eindigend op "/". */
function site_path(): string
{
    static $path = null;
    if ($path !== null) {
        return $path;
    }
    $script = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
    $file = realpath((string) ($_SERVER['SCRIPT_FILENAME'] ?? '')) ?: '';
    $root = realpath(APP_ROOT) ?: APP_ROOT;
    $rel = $file !== '' && str_starts_with($file, $root) ? str_replace('\\', '/', substr($file, strlen($root))) : '/' . basename($script);
    $prefix = str_ends_with($script, $rel) ? substr($script, 0, -strlen($rel)) : rtrim(dirname($script), '/');
    return $path = rtrim($prefix, '/') . '/';
}

/** Volledige URL (voor RSS en deel-links). */
function site_url(string $path = ''): string
{
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    $host = preg_replace('/[^A-Za-z0-9.:-]/', '', (string) ($_SERVER['HTTP_HOST'] ?? 'localhost'));
    return ($https ? 'https' : 'http') . '://' . $host . site_path() . ltrim($path, '/');
}

/** Huidige tijd in Nederlandse tijd, in het formaat van de database. */
function now_local(): string
{
    return date('Y-m-d H:i:s');
}

function nl_date(string $datetime, bool $withYear = true): string
{
    $months = ['januari', 'februari', 'maart', 'april', 'mei', 'juni', 'juli', 'augustus', 'september', 'oktober', 'november', 'december'];
    $t = strtotime($datetime) ?: time();
    return (int) date('j', $t) . ' ' . $months[(int) date('n', $t) - 1] . ($withYear ? ' ' . date('Y', $t) : '');
}

function plain_text(string $html): string
{
    $text = html_entity_decode(strip_tags(preg_replace('~<(/p|br|/h[1-6]|/li|/blockquote)[^>]*>~i', ' $0', $html) ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    return trim(preg_replace('/\s+/u', ' ', $text) ?? '');
}

function make_excerpt(string $html, int $max = 180): string
{
    $text = plain_text($html);
    if (mb_strlen($text) <= $max) {
        return $text;
    }
    $cut = mb_substr($text, 0, $max);
    $space = mb_strrpos($cut, ' ');
    return rtrim(mb_substr($cut, 0, $space ?: $max), " ,.;:-—") . '…';
}

function reading_minutes(string $html): int
{
    $words = count(preg_split('/\s+/u', plain_text($html), -1, PREG_SPLIT_NO_EMPTY) ?: []);
    return max(1, (int) round($words / 200));
}

/** Gepubliceerde artikelen, nieuwste eerst. Artikelen met een datum in de toekomst wachten tot die datum. */
function published_posts(?int $limit = null): array
{
    $sql = "SELECT * FROM posts WHERE status = 'gepubliceerd' AND published_at <= ? ORDER BY published_at DESC, id DESC";
    if ($limit !== null) {
        $sql .= ' LIMIT ' . max(1, $limit);
    }
    $st = db()->prepare($sql);
    $st->execute([now_local()]);
    return $st->fetchAll();
}

function post_by_slug(string $slug): ?array
{
    $st = db()->prepare("SELECT * FROM posts WHERE slug = ? AND status = 'gepubliceerd' AND published_at <= ?");
    $st->execute([$slug, now_local()]);
    return $st->fetch() ?: null;
}

function post(int $id): ?array
{
    $st = db()->prepare('SELECT * FROM posts WHERE id = ?');
    $st->execute([$id]);
    return $st->fetch() ?: null;
}

function post_url(array $p): string
{
    return site_path() . 'blog/' . rawurlencode($p['slug']);
}

/** Artikeltekst uit de database klaarmaken voor de browser: afbeeldingen uit /uploads krijgen het juiste pad. */
function render_body(string $html): string
{
    return preg_replace('~(<img[^>]*\ssrc=")uploads/~i', '$1' . site_path() . 'uploads/', $html) ?? $html;
}
