<?php
// ------------------------------------------------------------------
// Instellingen voor whjdsv.nl
// ------------------------------------------------------------------

// Wachtwoord voor /admin.php.
// De hash staat NIET in dit bestand maar in data/wachtwoord.php, zodat een
// nieuwe versie van de site (of een automatische publicatie) hem nooit overschrijft.
// Aanmaken: open admin.php; zolang er nog geen wachtwoord is, kun je het daar
// meteen instellen. Wijzigen kan in het beheer. Vergeten? Verwijder
// data/wachtwoord.php via FTP en stel op admin.php een nieuw wachtwoord in.
$__pw = is_file(__DIR__ . '/data/wachtwoord.php') ? (include __DIR__ . '/data/wachtwoord.php') : '';
define('ADMIN_PASSWORD_HASH', is_string($__pw) ? trim($__pw) : '');
unset($__pw);

// Mappen (normaal niet aanpassen)
define('DATA_DIR', __DIR__ . '/data');
define('UPLOADS_DIR', __DIR__ . '/uploads');
define('UPLOADS_URL', 'uploads');

// Afbeeldingen die nog op de oude WordPress-site staan, kunnen vanuit
// het beheer naar uploads/ gekopieerd worden. Alleen deze host is toegestaan.
define('OLD_SITE_HOST', 'whjdsv.nl');

// Maximale grootte van een upload (bytes)
define('MAX_UPLOAD_BYTES', 8 * 1024 * 1024);

session_name('whjdsv_admin');
