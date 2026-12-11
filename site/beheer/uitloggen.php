<?php
declare(strict_types=1);
require __DIR__ . '/../inc/admin.php';
check_csrf();

$_SESSION = [];
session_regenerate_id(true);
session_destroy();
redirect('index.php');
