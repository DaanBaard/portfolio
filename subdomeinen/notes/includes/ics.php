<?php
/**
 * Bouwt een .ics-bestand (iCalendar) voor één notitie, zodat die als
 * agenda-afspraak geïmporteerd kan worden in Google Agenda, Outlook,
 * Apple Agenda, etc.
 */
declare(strict_types=1);

function ics_escape(string $s): string
{
    return str_replace(
        ['\\', ';', ',', "\r\n", "\n"],
        ['\\\\', '\\;', '\\,', '\\n', '\\n'],
        $s
    );
}

/** Vouwt regels op 75 tekens conform RFC 5545 (vervolgregels beginnen met een spatie). */
function ics_fold(string $line): string
{
    if (strlen($line) <= 75) {
        return $line;
    }
    $out = '';
    while (strlen($line) > 75) {
        $out .= substr($line, 0, 75) . "\r\n ";
        $line = substr($line, 75);
    }
    return $out . $line;
}

function build_ics_for_note(array $note, string $date, string $time, string $duration): string
{
    $title = $note['title'] !== '' ? $note['title'] : '(Zonder titel)';

    $descriptionLines = [];
    if ($note['type'] === 'list') {
        $items = $note['items'] ? json_decode($note['items'], true) : [];
        foreach ($items as $item) {
            $mark = !empty($item['checked']) ? '[x]' : '[ ]';
            $descriptionLines[] = $mark . ' ' . (string)($item['text'] ?? '');
        }
    } elseif (!empty($note['content'])) {
        $descriptionLines = preg_split('/\r\n|\r|\n/', (string) $note['content']);
    }
    $description = implode("\n", $descriptionLines);

    $uid = 'note-' . $note['id'] . '-' . substr(md5((string) $note['id'] . $note['updated_at']), 0, 8) . '@loof';
    $dtstamp = gmdate('Ymd\THis\Z');

    if ($duration === 'allday') {
        $startDate = str_replace('-', '', $date);
        $endDate = date('Ymd', strtotime($date . ' +1 day'));
        $dtLines = [
            'DTSTART;VALUE=DATE:' . $startDate,
            'DTEND;VALUE=DATE:' . $endDate,
        ];
    } else {
        $minutes = (int) $duration;
        if ($minutes <= 0) $minutes = 60;
        $startTs = strtotime("$date $time");
        $endTs = $startTs + $minutes * 60;
        $dtLines = [
            'DTSTART:' . date('Ymd\THis', $startTs),
            'DTEND:' . date('Ymd\THis', $endTs),
        ];
    }

    $lines = array_merge([
        'BEGIN:VCALENDAR',
        'VERSION:2.0',
        'PRODID:-//Loof//Notities//NL',
        'CALSCALE:GREGORIAN',
        'METHOD:PUBLISH',
        'BEGIN:VEVENT',
        'UID:' . $uid,
        'DTSTAMP:' . $dtstamp,
    ], $dtLines, [
        'SUMMARY:' . ics_escape($title),
    ]);

    if ($description !== '') {
        $lines[] = 'DESCRIPTION:' . ics_escape($description);
    }
    $lines[] = 'END:VEVENT';
    $lines[] = 'END:VCALENDAR';

    $folded = array_map('ics_fold', $lines);
    return implode("\r\n", $folded) . "\r\n";
}
