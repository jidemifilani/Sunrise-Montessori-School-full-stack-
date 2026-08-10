<?php
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(403);
    exit('Direct access not permitted.');
}

// Clubs this staff/admin user may post activities for. Admins get every club; staff
// only the ones they've been assigned in Admin -> Club Teachers.
function accessible_clubs(PDO $pdo, $user) {
    if ($user['role'] === 'admin') {
        return $pdo->query("SELECT * FROM clubs ORDER BY name")->fetchAll();
    }
    $st = $pdo->prepare("SELECT c.* FROM clubs c
        JOIN club_teachers ct ON ct.club_id = c.id
        WHERE ct.user_id = ? ORDER BY c.name");
    $st->execute([$user['id']]);
    return $st->fetchAll();
}

function can_manage_club(PDO $pdo, $user, $clubId) {
    foreach (accessible_clubs($pdo, $user) as $c) {
        if ((int)$c['id'] === (int)$clubId) return true;
    }
    return false;
}

// Call at the top of a POST handler for a specific club_id; 403s if not permitted.
function require_club_access(PDO $pdo, $user, $clubId) {
    if (!can_manage_club($pdo, $user, $clubId)) {
        http_response_code(403);
        exit('You are not assigned to this club.');
    }
}

// Normalises a YouTube/Vimeo URL (watch, share, or embed form) into a safe embed URL.
// Returns null for anything else — only these two domains are ever allowed into an
// <iframe src>, since this field is admin/staff-supplied but still renders to every
// public visitor.
function video_embed_url($url) {
    $url = trim((string)$url);
    if (!preg_match('#^https?://#i', $url)) return null;

    if (preg_match('#(?:youtube\.com/(?:watch\?v=|embed/|shorts/)|youtu\.be/)([A-Za-z0-9_-]{6,})#i', $url, $m)) {
        return 'https://www.youtube.com/embed/' . $m[1];
    }
    if (preg_match('#vimeo\.com/(?:video/)?(\d+)#i', $url, $m)) {
        return 'https://player.vimeo.com/video/' . $m[1];
    }
    return null;
}