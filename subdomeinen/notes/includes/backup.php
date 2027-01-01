<?php
/**
 * Genereert een back-up van alle notities als .docx-bestand en verstuurt
 * die per e-mail. Bewust zonder externe libraries (geen Composer nodig) —
 * gebruikt alleen de ZipArchive-extensie die op vrijwel elke PHP-hosting
 * standaard aanwezig is.
 */
declare(strict_types=1);

function docx_escape(string $s): string
{
    return htmlspecialchars($s, ENT_QUOTES | ENT_XML1, 'UTF-8');
}

function docx_heading(string $text, int $sizeHalfPoints = 32): string
{
    return '<w:p><w:pPr><w:spacing w:before="240" w:after="120"/></w:pPr>'
        . '<w:r><w:rPr><w:b/><w:sz w:val="' . $sizeHalfPoints . '"/><w:szCs w:val="' . $sizeHalfPoints . '"/></w:rPr>'
        . '<w:t xml:space="preserve">' . docx_escape($text) . '</w:t></w:r></w:p>';
}

function docx_paragraph(string $text, bool $bold = false, int $sizeHalfPoints = 22, bool $italic = false): string
{
    if ($text === '') {
        return '<w:p/>';
    }
    $rpr = '<w:rPr>' . ($bold ? '<w:b/>' : '') . ($italic ? '<w:i/>' : '')
        . '<w:sz w:val="' . $sizeHalfPoints . '"/><w:szCs w:val="' . $sizeHalfPoints . '"/></w:rPr>';
    return '<w:p><w:r>' . $rpr . '<w:t xml:space="preserve">' . docx_escape($text) . '</w:t></w:r></w:p>';
}

/**
 * Bouwt een .docx-bestand met alle notities van alle gebruikers en geeft
 * het pad naar het tijdelijke bestand terug. De aanroeper is verantwoordelijk
 * voor het opruimen ervan.
 */
function generate_notes_backup_docx(): string
{
    if (!class_exists('ZipArchive')) {
        throw new RuntimeException('De PHP-extensie "zip" ontbreekt op deze server.');
    }

    $stmt = db()->query(
        'SELECT n.*, u.username FROM notes n
         JOIN users u ON u.id = n.user_id
         ORDER BY u.username ASC, n.archived ASC, n.pinned DESC, n.updated_at DESC'
    );
    $notes = $stmt->fetchAll();
    $attStmt = db()->prepare('SELECT original_name FROM attachments WHERE note_id = ?');

    $body = docx_heading('Loof — back-up van notities', 40);
    $body .= docx_paragraph('Gegenereerd op ' . date('d-m-Y H:i'), false, 18, true);
    $body .= '<w:p/>';

    if (!$notes) {
        $body .= docx_paragraph('Er zijn nog geen notities.', false, 22, true);
    }

    $currentUser = null;
    foreach ($notes as $note) {
        if ($note['username'] !== $currentUser) {
            $currentUser = $note['username'];
            $body .= docx_heading('Gebruiker: ' . $currentUser, 28);
        }

        $title = $note['title'] !== '' ? $note['title'] : '(Zonder titel)';
        if ($note['archived']) $title .= ' [gearchiveerd]';
        if ($note['pinned']) $title .= ' [vastgezet]';
        $body .= docx_paragraph($title, true, 24);
        $body .= docx_paragraph('Laatst gewijzigd: ' . date('d-m-Y H:i', strtotime($note['updated_at'])), false, 16, true);

        if ($note['type'] === 'list') {
            $items = $note['items'] ? json_decode($note['items'], true) : [];
            foreach ($items as $item) {
                $mark = !empty($item['checked']) ? "\u{2611}" : "\u{2610}";
                $body .= docx_paragraph($mark . ' ' . (string)($item['text'] ?? ''));
            }
        } elseif (!empty($note['content'])) {
            foreach (preg_split('/\r\n|\r|\n/', (string)$note['content']) as $line) {
                $body .= docx_paragraph($line);
            }
        }

        $attStmt->execute([$note['id']]);
        $files = $attStmt->fetchAll();
        if ($files) {
            $names = implode(', ', array_column($files, 'original_name'));
            $body .= docx_paragraph('Bijlagen (bestandsnamen, niet ingesloten): ' . $names, false, 16, true);
        }

        $body .= '<w:p/>';
    }

    $documentXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
        . '<w:body>' . $body
        . '<w:sectPr><w:pgSz w:w="11906" w:h="16838"/>'
        . '<w:pgMar w:top="1417" w:right="1417" w:bottom="1417" w:left="1417" w:header="708" w:footer="708" w:gutter="0"/></w:sectPr>'
        . '</w:body></w:document>';

    $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
        . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
        . '<Default Extension="xml" ContentType="application/xml"/>'
        . '<Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>'
        . '</Types>';

    $rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/>'
        . '</Relationships>';

    $tmpPath = sys_get_temp_dir() . '/loof-backup-' . bin2hex(random_bytes(6)) . '.docx';
    $zip = new ZipArchive();
    if ($zip->open($tmpPath, ZipArchive::CREATE) !== true) {
        throw new RuntimeException('Kon geen tijdelijk .docx-bestand aanmaken.');
    }
    $zip->addFromString('[Content_Types].xml', $contentTypes);
    $zip->addFromString('_rels/.rels', $rels);
    $zip->addFromString('word/document.xml', $documentXml);
    $zip->close();

    return $tmpPath;
}

/**
 * Verstuurt het opgegeven .docx-bestand als bijlage via PHP's ingebouwde
 * mail()-functie (geen externe library nodig).
 */
function send_backup_email(string $docxPath, array $config, string $frequency = 'monthly'): void
{
    $to = $config['backup']['to_email'] ?? '';
    $from = $config['backup']['from_email'] ?? '';
    if ($to === '' || $from === '') {
        throw new RuntimeException('to_email of from_email ontbreekt in config.php.');
    }

    $isDaily = $frequency === 'daily';
    $filename = 'loof-backup-' . ($isDaily ? date('Y-m-d') : date('Y-m')) . '.docx';
    $boundary = md5(uniqid((string) mt_rand(), true));

    $headers = "MIME-Version: 1.0\r\n";
    $headers .= "From: Loof <$from>\r\n";
    $headers .= "Content-Type: multipart/mixed; boundary=\"$boundary\"\r\n";

    $frequencyLabel = $isDaily ? 'dagelijkse' : 'maandelijkse';
    $bodyText = "Hallo,\r\n\r\nHierbij de automatische $frequencyLabel back-up van je notities.\r\n"
        . "Dit bericht is automatisch verstuurd door Loof.\r\n";

    $message = "--$boundary\r\n";
    $message .= "Content-Type: text/plain; charset=UTF-8\r\n\r\n";
    $message .= $bodyText . "\r\n";
    $message .= "--$boundary\r\n";
    $message .= "Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document; name=\"$filename\"\r\n";
    $message .= "Content-Transfer-Encoding: base64\r\n";
    $message .= "Content-Disposition: attachment; filename=\"$filename\"\r\n\r\n";
    $message .= chunk_split(base64_encode((string) file_get_contents($docxPath)));
    $message .= "--$boundary--";

    $subject = 'Loof - back-up notities ' . ($isDaily ? date('d-m-Y') : date('F Y'));
    $ok = mail($to, $subject, $message, $headers);
    if (!$ok) {
        throw new RuntimeException('PHP mail() gaf aan dat het versturen is mislukt. Controleer of je hosting e-mail verzenden vanuit PHP toestaat.');
    }
}
