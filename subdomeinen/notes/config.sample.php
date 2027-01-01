<?php
/**
 * Kopieer dit bestand naar config.php en vul je eigen gegevens in.
 * config.php mag NOOIT publiek toegankelijk zijn of in een repo staan
 * (de meegeleverde .htaccess blokkeert dit al op Apache-hosting).
 */
return [
    'db' => [
        'host'    => 'localhost',
        'name'    => 'jouw_database',
        'user'    => 'jouw_gebruiker',
        'pass'    => 'jouw_wachtwoord',
        'charset' => 'utf8mb4',
    ],

    // Zet dit op true zodra je site via https bereikbaar is (aanbevolen).
    'force_https' => false,

    'uploads' => [
        // Maximale bestandsgrootte per upload, in MB.
        // Let op: je hosting heeft mogelijk ook een eigen limiet
        // (php.ini: upload_max_filesize / post_max_size) — de kleinste
        // van de twee geldt.
        'max_size_mb' => 8,

        // Toegestane bestandstypes (extensie => verwachte MIME-type(s)).
        'allowed_extensions' => [
            'jpg' => ['image/jpeg'],
            'jpeg' => ['image/jpeg'],
            'png' => ['image/png'],
            'gif' => ['image/gif'],
            'webp' => ['image/webp'],
            'pdf' => ['application/pdf'],
            'txt' => ['text/plain'],
            'doc' => ['application/msword'],
            'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document'],
            'xls' => ['application/vnd.ms-excel'],
            'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
            'zip' => ['application/zip', 'application/x-zip-compressed'],
        ],

        // Maximaal aantal bijlagen per notitie.
        'max_per_note' => 10,
    ],

    'backup' => [
        // Zet op false om de automatische back-up helemaal uit te schakelen.
        'enabled' => true,

        // Hoe vaak de back-up verstuurd mag worden: 'monthly' (1x per
        // maand, op de 1e) of 'daily' (1x per dag). Denk eraan ook je
        // cronjob-schema aan te passen als je dit wijzigt (zie README.md).
        'frequency' => 'monthly',

        // Waar de back-up naartoe moet.
        'to_email' => 'jij@voorbeeld.nl',

        // Het afzenderadres. Dit MOET een adres op je eigen domein zijn
        // (bijv. backup@jouwdomein.nl) — hostingproviders weigeren of
        // filteren e-mail vaak als het afzenderadres niet bij het domein
        // van de server hoort.
        'from_email' => 'backup@jouwdomein.nl',

        // Geheime sleutel, alleen nodig als je de back-up via een URL laat
        // aanroepen in plaats van via een echte cronjob op de server.
        // Verzin hier iets willekeurigs en langs (bijv. 32 tekens).
        'cron_token' => 'verander-dit-in-iets-geheims',
    ],
];
