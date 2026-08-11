<?php
// Serves events as iCalendar (.ics). No `id` = a subscribable feed of every upcoming
// event (paste this URL into Google Calendar/Outlook "subscribe by URL" and it stays
// in sync); ?id=X = a single-event download for a one-off "Add to Calendar" link.
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/helpers.php';

function ics_escape($text) {
    return str_replace(["\\", "\n", ",", ";"], ["\\\\", "\\n", "\\,", "\\;"], (string)$text);
}
function ics_event($e) {
    $date = str_replace('-', '', $e['event_date']);
    $stamp = gmdate('Ymd\THis\Z');
    return "BEGIN:VEVENT\r\n"
        . "UID:event-{$e['id']}@" . preg_replace('#^https?://#', '', site_base_url()) . "\r\n"
        . "DTSTAMP:$stamp\r\n"
        . "DTSTART;VALUE=DATE:$date\r\n"
        . "SUMMARY:" . ics_escape($e['title']) . "\r\n"
        . (!empty($e['location']) ? "LOCATION:" . ics_escape($e['location']) . "\r\n" : '')
        . (!empty($e['details']) ? "DESCRIPTION:" . ics_escape($e['details']) . "\r\n" : '')
        . "END:VEVENT\r\n";
}

$id = (int)($_GET['id'] ?? 0);
if ($id) {
    $st = $pdo->prepare("SELECT * FROM events WHERE id = ?");
    $st->execute([$id]);
    $events = $st->fetchAll();
    if (!$events) { http_response_code(404); exit('Event not found.'); }
    header('Content-Disposition: attachment; filename="event.ics"');
} else {
    $events = $pdo->query("SELECT * FROM events WHERE event_date >= CURDATE() ORDER BY event_date")->fetchAll();
}

header('Content-Type: text/calendar; charset=utf-8');
echo "BEGIN:VCALENDAR\r\nVERSION:2.0\r\nPRODID:-//" . ics_escape(SCHOOL_NAME) . "//Events//EN\r\nCALSCALE:GREGORIAN\r\n";
foreach ($events as $e) echo ics_event($e);
echo "END:VCALENDAR\r\n";