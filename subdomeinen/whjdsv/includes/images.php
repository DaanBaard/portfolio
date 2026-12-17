<?php
require_once __DIR__ . '/../config.php';

const ALLOWED_IMAGE_TYPES = [
    'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp',
    'image/gif' => 'gif', 'image/avif' => 'avif',
];

/** Controleer of de bytes echt een afbeelding zijn en sla ze op in uploads/. */
function store_image_bytes(string $bytes, string $origName): array
{
    if ($bytes === '' || strlen($bytes) > MAX_UPLOAD_BYTES) return ['ok' => false, 'error' => 'Leeg of te groot bestand'];
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->buffer($bytes) ?: '';
    if (!isset(ALLOWED_IMAGE_TYPES[$mime])) return ['ok' => false, 'error' => 'Alleen JPG, PNG, WebP, GIF of AVIF is toegestaan'];
    $ext = ALLOWED_IMAGE_TYPES[$mime];

    $base = strtolower(pathinfo($origName, PATHINFO_FILENAME));
    $base = trim(preg_replace('/[^a-z0-9]+/', '-', $base), '-') ?: 'afbeelding';
    $base = substr($base, 0, 40);
    $name = $base . '-' . bin2hex(random_bytes(3)) . '.' . $ext;

    if (!is_dir(UPLOADS_DIR)) mkdir(UPLOADS_DIR, 0755, true);
    if (file_put_contents(UPLOADS_DIR . '/' . $name, $bytes, LOCK_EX) === false) {
        return ['ok' => false, 'error' => 'Opslaan mislukt: is de map uploads/ schrijfbaar?'];
    }
    return ['ok' => true, 'path' => UPLOADS_URL . '/' . $name];
}

/** Afbeelding van de oude site downloaden (alleen OLD_SITE_HOST, alleen https). */
function fetch_old_image(string $url): array
{
    $p = parse_url($url);
    $host = strtolower($p['host'] ?? '');
    if (($p['scheme'] ?? '') !== 'https' || ($host !== OLD_SITE_HOST && $host !== 'www.' . OLD_SITE_HOST)) {
        return ['ok' => false, 'error' => 'Niet van de oude site'];
    }
    $bytes = false;
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => false, CURLOPT_TIMEOUT => 20,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTPS, CURLOPT_USERAGENT => 'whjdsv-site/1.0',
            CURLOPT_MAXFILESIZE => MAX_UPLOAD_BYTES,
        ]);
        $bytes = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);
        if ($code !== 200) $bytes = false;
    } else {
        $ctx = stream_context_create(['http' => ['timeout' => 20, 'follow_location' => 0, 'user_agent' => 'whjdsv-site/1.0']]);
        $bytes = @file_get_contents($url, false, $ctx, 0, MAX_UPLOAD_BYTES + 1);
    }
    if ($bytes === false || $bytes === '') return ['ok' => false, 'error' => 'Downloaden mislukt'];
    return store_image_bytes($bytes, basename($p['path'] ?? 'afbeelding'));
}
