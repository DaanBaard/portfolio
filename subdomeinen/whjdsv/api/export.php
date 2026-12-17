<?php
// Download een back-up van alle inhoud (JSON).
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/content.php';
require_login_api();
$c = load_content();
header('Content-Type: application/json; charset=utf-8');
header('Content-Disposition: attachment; filename="whjdsv-backup-' . date('Y-m-d') . '.json"');
echo json_encode($c, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
