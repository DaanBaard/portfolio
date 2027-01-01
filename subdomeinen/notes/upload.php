<?php
/**
 * Verwerkt een bestandsupload (multipart/form-data) voor een specifieke notitie.
 */
require __DIR__ . '/includes/db.php';
header('Content-Type: application/json; charset=utf-8');
require_login();
csrf_check();

$userId = current_user_id();
$noteId = (int)($_POST['note_id'] ?? 0);

// Controleer dat de notitie echt van deze gebruiker is.
$stmt = db()->prepare('SELECT id FROM notes WHERE id = ? AND user_id = ?');
$stmt->execute([$noteId, $userId]);
if (!$stmt->fetch()) {
    http_response_code(404);
    echo json_encode(['error' => 'Notitie niet gevonden.']);
    exit;
}

$maxPerNote = (int)($config['uploads']['max_per_note'] ?? 10);
$stmt = db()->prepare('SELECT COUNT(*) FROM attachments WHERE note_id = ?');
$stmt->execute([$noteId]);
$count = (int)$stmt->fetchColumn();
if ($count >= $maxPerNote) {
    echo json_encode(['error' => "Maximaal $maxPerNote bijlagen per notitie."]);
    exit;
}

if (empty($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
    $err = $_FILES['file']['error'] ?? UPLOAD_ERR_NO_FILE;
    $msg = $err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE
        ? 'Bestand is te groot voor deze server.'
        : 'Upload mislukt. Probeer het opnieuw.';
    echo json_encode(['error' => $msg]);
    exit;
}

$file = $_FILES['file'];
$maxBytes = (int)($config['uploads']['max_size_mb'] ?? 8) * 1024 * 1024;
if ($file['size'] > $maxBytes) {
    echo json_encode(['error' => 'Bestand is te groot (max ' . ($config['uploads']['max_size_mb'] ?? 8) . ' MB).']);
    exit;
}

$ext = validate_upload($file, $config);
if ($ext === null) {
    echo json_encode(['error' => 'Dit bestandstype is niet toegestaan.']);
    exit;
}

$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mime = finfo_file($finfo, $file['tmp_name']);
finfo_close($finfo);

$storedName = generate_stored_name($ext);
$dir = uploads_dir($userId);

if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $storedName)) {
    http_response_code(500);
    echo json_encode(['error' => 'Opslaan van bestand is mislukt.']);
    exit;
}

$originalName = mb_substr($file['name'], 0, 255);
$stmt = db()->prepare(
    'INSERT INTO attachments (note_id, user_id, stored_name, original_name, mime_type, size)
     VALUES (?, ?, ?, ?, ?, ?)'
);
$stmt->execute([$noteId, $userId, $storedName, $originalName, $mime, $file['size']]);

echo json_encode([
    'id' => (int) db()->lastInsertId(),
    'original_name' => $originalName,
    'mime_type' => $mime,
    'size' => (int) $file['size'],
]);
