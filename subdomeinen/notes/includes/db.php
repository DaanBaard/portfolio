<?php
/**
 * Loof — kernbestand: database, sessie, CSRF en hulpfuncties.
 * Wordt aan het begin van elke pagina ingeladen.
 */

declare(strict_types=1);
error_reporting(E_ALL);
ini_set('display_errors', '0'); // nooit foutmeldingen tonen aan bezoekers

$configFile = __DIR__ . '/../config.php';
if (!file_exists($configFile)) {
    http_response_code(500);
    die('Configuratie ontbreekt. Kopieer config.sample.php naar config.php en vul je gegevens in.');
}
$config = require $configFile;

// --- HTTPS afdwingen (indien ingeschakeld in config.php) -------------------
$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

if (!empty($config['force_https']) && !$isHttps) {
    $redirect = 'https://' . ($_SERVER['HTTP_HOST'] ?? '') . ($_SERVER['REQUEST_URI'] ?? '/');
    header('Location: ' . $redirect, true, 301);
    exit;
}

// --- Sessie: veilige cookie-instellingen VOOR session_start -----------------
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'domain'   => '',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    ini_set('session.use_strict_mode', '1');
    session_start();
}

// --- Database connectie (PDO, altijd prepared statements) ------------------
function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        global $config;
        $c   = $config['db'];
        $dsn = "mysql:host={$c['host']};dbname={$c['name']};charset={$c['charset']}";
        try {
            $pdo = new PDO($dsn, $c['user'], $c['pass'], [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            http_response_code(500);
            die('Kan geen verbinding maken met de database. Controleer config.php.');
        }
    }
    return $pdo;
}

// --- CSRF-bescherming --------------------------------------------------------
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

/** Kernfunctie: geeft alleen true/false terug, zonder zelf te reageren. */
function verify_csrf_token(string $token): bool
{
    return !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $token);
}

/** Voor JSON-API's (leest het token uit de header, stuurt bij falen JSON + exit). */
function csrf_check(): void
{
    $sent = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!verify_csrf_token($sent)) {
        http_response_code(403);
        echo json_encode(['error' => 'Ongeldig beveiligingstoken. Herlaad de pagina.']);
        exit;
    }
}

// --- Login helpers -----------------------------------------------------------
function current_user_id(): ?int
{
    return $_SESSION['user_id'] ?? null;
}

function require_login(): void
{
    if (current_user_id() === null) {
        $isApi = str_ends_with($_SERVER['SCRIPT_NAME'], 'api.php');
        if ($isApi) {
            http_response_code(401);
            echo json_encode(['error' => 'Niet ingelogd.']);
        } else {
            header('Location: login.php');
        }
        exit;
    }
}

// Simpele bruteforce-bescherming: max 5 mislukte pogingen, dan 10 min. op slot.
const MAX_LOGIN_ATTEMPTS = 5;
const LOCKOUT_MINUTES    = 10;

function is_locked(array $user): bool
{
    return !empty($user['locked_until']) && strtotime($user['locked_until']) > time();
}

function register_failed_login(int $userId, int $attempts): void
{
    $stmt = db()->prepare(
        'UPDATE users SET failed_attempts = ?, locked_until = ? WHERE id = ?'
    );
    $lockedUntil = $attempts >= MAX_LOGIN_ATTEMPTS
        ? date('Y-m-d H:i:s', time() + LOCKOUT_MINUTES * 60)
        : null;
    $stmt->execute([$attempts, $lockedUntil, $userId]);
}

function reset_failed_login(int $userId): void
{
    db()->prepare('UPDATE users SET failed_attempts = 0, locked_until = NULL WHERE id = ?')
        ->execute([$userId]);
}

/** Pad naar een css/js-bestand met versie erachter, zodat browsers na een update meteen de nieuwe ophalen. */
function asset(string $path): string
{
    return $path . '?v=' . (int) @filemtime(__DIR__ . '/../' . $path);
}

// --- Kleine hulpfuncties -------------------------------------------------------
function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

function json_input(): array
{
    $raw = file_get_contents('php://input');
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

const NOTE_COLORS = ['default', 'sage', 'moss', 'mist', 'sand', 'clay'];

// --- Bijlagen: opslag- en validatiehelpers ----------------------------------
function uploads_dir(int $userId): string
{
    $dir = __DIR__ . '/../storage/uploads/' . $userId;
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    return $dir;
}

function generate_stored_name(string $extension): string
{
    return bin2hex(random_bytes(16)) . '.' . $extension;
}

/**
 * Controleert of een geüpload bestand toegestaan is: whitelist op extensie
 * ÉN een check van het werkelijke MIME-type (niet het door de browser
 * opgegeven type, dat is te vervalsen). Geeft de genormaliseerde extensie
 * terug, of null als het bestand geweigerd moet worden.
 */
function validate_upload(array $file, array $config): ?string
{
    $allowed = $config['uploads']['allowed_extensions'] ?? [];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!isset($allowed[$ext])) {
        return null;
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $realMime = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    if (!in_array($realMime, $allowed[$ext], true)) {
        return null;
    }

    // Extra controle voor afbeeldingen: moet echt een geldige afbeelding zijn.
    if (str_starts_with($realMime, 'image/') && @getimagesize($file['tmp_name']) === false) {
        return null;
    }

    return $ext;
}

function safe_filename_for_header(string $name): string
{
    $name = preg_replace('/[\r\n"]/', '', $name);
    return basename($name);
}

// --- Pagina's ("tabs"): schema-migratie voor bestaande installaties ---------
/**
 * Zorgt dat de 'pages'-tabel en de 'page_id'-kolom op notes bestaan. Draait
 * maar één keer echt (daarna staat er een markeringsbestand), zodat dit geen
 * overhead geeft op elk verzoek. Nieuwe installaties hebben dit al via
 * db.sql, maar bestaande installaties krijgen het zo alsnog, zonder dat er
 * iets handmatig in de database aangepast hoeft te worden.
 */
function ensure_pages_schema(): void
{
    static $checked = false;
    if ($checked) return;
    $checked = true;

    $marker = __DIR__ . '/../storage/.pages_migrated';
    if (is_file($marker)) return;

    $pdo = db();
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS pages (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            user_id INT UNSIGNED NOT NULL,
            name VARCHAR(100) NOT NULL,
            sort_order INT NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            CONSTRAINT fk_pages_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            INDEX idx_pages_user (user_id, sort_order)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );

    $col = $pdo->query("SHOW COLUMNS FROM notes LIKE 'page_id'")->fetch();
    if (!$col) {
        $pdo->exec("ALTER TABLE notes ADD COLUMN page_id INT UNSIGNED NULL AFTER user_id");
        $pdo->exec("ALTER TABLE notes ADD CONSTRAINT fk_notes_page FOREIGN KEY (page_id) REFERENCES pages(id) ON DELETE SET NULL");
        $pdo->exec("ALTER TABLE notes ADD INDEX idx_page (page_id)");
    }

    // Bestaande gebruikers krijgen een standaardpagina "Notities", en al
    // hun bestaande notities (die nog geen pagina hebben) gaan daar naartoe.
    $users = $pdo->query('SELECT id FROM users')->fetchAll();
    foreach ($users as $u) {
        $userId = (int) $u['id'];
        $pageId = ensure_user_has_default_page($userId);
        $pdo->prepare('UPDATE notes SET page_id = ? WHERE user_id = ? AND page_id IS NULL')
            ->execute([$pageId, $userId]);
    }

    @file_put_contents($marker, date('c'));
}

/**
 * Geeft de eerste/standaardpagina van een gebruiker terug, en maakt er één
 * aan ("Notities") als die nog geen enkele pagina heeft. Licht genoeg om op
 * elk verzoek te draaien (één query in het normale geval).
 */
function ensure_user_has_default_page(int $userId): int
{
    $stmt = db()->prepare('SELECT id FROM pages WHERE user_id = ? ORDER BY sort_order ASC, id ASC LIMIT 1');
    $stmt->execute([$userId]);
    $row = $stmt->fetch();
    if ($row) {
        return (int) $row['id'];
    }
    db()->prepare('INSERT INTO pages (user_id, name, sort_order) VALUES (?, ?, 0)')
        ->execute([$userId, 'Notities']);
    return (int) db()->lastInsertId();
}
