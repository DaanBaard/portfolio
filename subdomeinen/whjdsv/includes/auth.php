<?php
require_once __DIR__ . '/../config.php';

function start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) return;
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Strict',
    ]);
    session_start();
}

function is_logged_in(): bool
{
    start_session();
    return !empty($_SESSION['admin']);
}

function csrf_token(): string
{
    start_session();
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}

/** Voor API-aanroepen: ingelogd + POST + geldige CSRF-header, anders JSON-fout. */
function require_login_api(): void
{
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    if (!is_logged_in()) {
        http_response_code(401);
        echo json_encode(['ok' => false, 'error' => 'Niet ingelogd. Ververs de pagina en log opnieuw in.']);
        exit;
    }
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    if ($method !== 'GET') {
        $sent = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf'] ?? '');
        if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
            http_response_code(403);
            echo json_encode(['ok' => false, 'error' => 'Sessie verlopen. Ververs de pagina.']);
            exit;
        }
    }
}

function json_out(array $data, int $code = 200): void
{
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/** Eenvoudige rem op inlogpogingen (per IP, in data/). */
function login_throttle_check(): int
{
    $f = DATA_DIR . '/login_attempts.json';
    $all = is_file($f) ? (json_decode((string)file_get_contents($f), true) ?: []) : [];
    $ip = hash('sha256', $_SERVER['REMOTE_ADDR'] ?? '');
    $rec = $all[$ip] ?? ['n' => 0, 't' => 0];
    if ($rec['n'] >= 5 && time() - $rec['t'] < 600) return 600 - (time() - $rec['t']);
    return 0;
}

function login_throttle_register(bool $success): void
{
    $f = DATA_DIR . '/login_attempts.json';
    $all = is_file($f) ? (json_decode((string)file_get_contents($f), true) ?: []) : [];
    $ip = hash('sha256', $_SERVER['REMOTE_ADDR'] ?? '');
    if ($success) {
        unset($all[$ip]);
    } else {
        $rec = $all[$ip] ?? ['n' => 0, 't' => 0];
        if (time() - $rec['t'] >= 600) $rec['n'] = 0;
        $all[$ip] = ['n' => $rec['n'] + 1, 't' => time()];
    }
    // oude regels opruimen
    foreach ($all as $k => $r) if (time() - $r['t'] > 3600) unset($all[$k]);
    @file_put_contents($f, json_encode($all), LOCK_EX);
}

const PASSWORD_FILE = DATA_DIR . '/wachtwoord.php';
const PASSWORD_MIN_LENGTH = 10;

/** Controleer een nieuw wachtwoord; geeft een foutmelding of '' terug. */
function password_problem(string $pw, string $repeat): string
{
    if (mb_strlen($pw) < PASSWORD_MIN_LENGTH) return 'Kies een wachtwoord van minstens ' . PASSWORD_MIN_LENGTH . ' tekens.';
    if ($pw !== $repeat) return 'De twee wachtwoorden zijn niet gelijk.';
    return '';
}

/**
 * Sla de hash op in data/wachtwoord.php.
 * $onlyIfNew: alleen aanmaken als er nog geen wachtwoord is (eerste keer instellen);
 * dan kan een tweede bezoeker het nooit overschrijven.
 */
function store_password(string $pw, bool $onlyIfNew): bool
{
    if (!is_dir(DATA_DIR)) mkdir(DATA_DIR, 0755, true);
    $php = "<?php\n// Wachtwoord-hash voor admin.php. Verwijder dit bestand om op admin.php een nieuw wachtwoord in te stellen.\nreturn " . var_export(password_hash($pw, PASSWORD_DEFAULT), true) . ";\n";
    if ($onlyIfNew) {
        $fh = @fopen(PASSWORD_FILE, 'x'); // mislukt als het bestand al bestaat
        if (!$fh) return false;
        $ok = fwrite($fh, $php) !== false;
        fclose($fh);
        return $ok;
    }
    $tmp = PASSWORD_FILE . '.' . bin2hex(random_bytes(4)) . '.tmp';
    if (file_put_contents($tmp, $php, LOCK_EX) === false) return false;
    if (function_exists('opcache_invalidate')) @opcache_invalidate(PASSWORD_FILE, true);
    return rename($tmp, PASSWORD_FILE);
}
