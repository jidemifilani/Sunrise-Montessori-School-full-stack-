<?php
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(403);
    exit('Direct access not permitted.');
}
function esc($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

function send_security_headers() {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    // HSTS only has any effect when sent over a connection that's already HTTPS, so it's
    // gated the same way as the session cookie's 'secure' flag — safe to leave in place
    // even before the site's real HTTPS deployment is confirmed.
    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
        header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
    }
    header("Content-Security-Policy: default-src 'self'; "
        . "script-src 'self' 'unsafe-inline'; "
        . "style-src 'self' 'unsafe-inline'; "
        . "font-src 'self'; "
        . "img-src 'self' data:; "
        . "connect-src 'self'; "
        // Club activity videos only ever embed these two domains (see video_embed_url()
        // in includes/clubs.php, which rejects anything else before it reaches the DB).
        // google.com is the Contact page's map embed (no API key needed for this form).
        . "frame-src https://www.youtube.com https://player.vimeo.com https://www.google.com; "
        . "frame-ancestors 'self'; "
        . "base-uri 'self'; "
        . "form-action 'self';");
}

// Cache-busting query string for a static asset, e.g. asset_url('assets/css/style.css').
function asset_url($path) {
    $path = ltrim($path, '/');
    $full = __DIR__ . '/../' . $path;
    $v = @filemtime($full) ?: time();
    return '/' . $path . '?v=' . $v;
}

function redirect($path) { header('Location: ' . $path); exit; }

// Scheme + host (no trailing slash), for building absolute URLs.
function site_base_url() {
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
    return rtrim(defined('BASE_URL') && BASE_URL ? BASE_URL : ($scheme . ($_SERVER['HTTP_HOST'] ?? 'localhost')), '/');
}
// Absolute URL of the current request, for canonical/OG tags and JSON-LD.
function current_url() {
    return site_base_url() . ($_SERVER['REQUEST_URI'] ?? '/');
}

function flash($msg = null) {
    if ($msg !== null) { $_SESSION['flash'] = $msg; return; }
    if (!empty($_SESSION['flash'])) {
        $m = $_SESSION['flash']; unset($_SESSION['flash']);
        return '<div class="flash">' . esc($m) . '</div>';
    }
    return '';
}

function csrf_token() {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field() { return '<input type="hidden" name="csrf" value="' . csrf_token() . '">'; }
function csrf_check() {
    $token = $_POST['csrf'] ?? '';
    $expected = $_SESSION['csrf'] ?? '';
    if (!$expected || !is_string($token) || !hash_equals($expected, $token)) {
        http_response_code(403); exit('Invalid CSRF token.');
    }
}

function notify_admin($subject, $body) {
    $emailed = send_mail(ADMIN_NOTIFY_EMAIL, SCHOOL_NAME . ' Admin', $subject, $body);
    if (ADMIN_NOTIFY_PHONE) send_sms(ADMIN_NOTIFY_PHONE, $subject . ' — check your email for details.');
    return $emailed;
}

function naira($amount) { return '₦' . number_format((float)$amount, 2); }

// Splits an admin-entered "one item per line" textarea (e.g. job requirements) into a
// clean array of non-empty, trimmed lines — for rendering as a bullet list.
function text_lines($text) {
    return array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string)$text))));
}

// 1 -> "st", 2 -> "nd", 3 -> "rd", 4-20 -> "th", 21 -> "st", etc. — for report card position.
function ordinal_suffix($n) {
    $n = (int)$n;
    if ($n % 100 >= 11 && $n % 100 <= 13) return 'th';
    return ['th', 'st', 'nd', 'rd'][$n % 10] ?? 'th';
}

// Looks up the admin-managed grading scale (Admin -> Grading Scale) instead of a
// hardcoded band, so each school can set its own cutoffs for its report cards.
// Falls back to a plain A-F/80-65-50-40 split if no scale rows exist yet.
function calc_grade(PDO $pdo, $score) {
    static $scale = null;
    if ($scale === null) $scale = $pdo->query("SELECT * FROM grade_scale ORDER BY min_score DESC")->fetchAll();
    $score = (float)$score;
    foreach ($scale as $band) {
        if ($score >= (float)$band['min_score'] && $score <= (float)$band['max_score']) return $band['grade'];
    }
    if ($scale) return end($scale)['grade'];
    return $score >= 80 ? 'A' : ($score >= 65 ? 'B' : ($score >= 50 ? 'C' : ($score >= 40 ? 'D' : 'F')));
}

// The label (e.g. "Excellent") for a grade letter, from the same admin-managed scale.
function grade_label(PDO $pdo, $grade) {
    static $labels = null;
    if ($labels === null) {
        $labels = $pdo->query("SELECT grade, label FROM grade_scale")->fetchAll(PDO::FETCH_KEY_PAIR);
    }
    return $labels[$grade] ?? '';
}

// ---- Pagination ----
function current_page() {
    $p = (int)($_GET['page'] ?? 1);
    return $p > 0 ? $p : 1;
}
function paginate_count(PDO $pdo, $countSql, $params = [], $perPage = 20) {
    $st = $pdo->prepare($countSql);
    $st->execute($params);
    $total = (int)$st->fetchColumn();
    $totalPages = max(1, (int)ceil($total / $perPage));
    $page = min(current_page(), $totalPages);
    return ['page' => $page, 'totalPages' => $totalPages, 'offset' => ($page - 1) * $perPage, 'perPage' => $perPage, 'total' => $total];
}
function render_pagination($page, $totalPages, $baseUrl) {
    if ($totalPages <= 1) return '';
    $sep = strpos($baseUrl, '?') === false ? '?' : '&';
    $html = '<div class="pagination" style="margin-top:1rem;display:flex;gap:.6rem;flex-wrap:wrap;align-items:center">';
    for ($i = 1; $i <= $totalPages; $i++) {
        $style = $i === $page ? ' style="font-weight:700;text-decoration:underline"' : '';
        $html .= '<a href="' . esc($baseUrl . $sep . 'page=' . $i) . '"' . $style . '>' . $i . '</a>';
    }
    $html .= '</div>';
    return $html;
}

// ---- Public form protection (honeypot + rate limit + duplicate-submit guard) ----
function client_ip() {
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

// Returns true if this IP has hit $max submissions of $form within $windowMinutes.
function form_rate_limited(PDO $pdo, $form, $max = 3, $windowMinutes = 10) {
    $ipHash = hash('sha256', client_ip());
    $st = $pdo->prepare("SELECT COUNT(*) FROM form_throttle
        WHERE ip_hash = ? AND form = ? AND created_at > (NOW() - INTERVAL ? MINUTE)");
    $st->execute([$ipHash, $form, $windowMinutes]);
    return (int)$st->fetchColumn() >= $max;
}
function record_form_submission(PDO $pdo, $form) {
    $pdo->prepare("INSERT INTO form_throttle (ip_hash, form) VALUES (?, ?)")
        ->execute([hash('sha256', client_ip()), $form]);
}

// One-time token per form: guards against double-click / back-button resubmission
// creating duplicate rows. Consumed (removed from session) on first successful check.
function form_token($formName) {
    if (empty($_SESSION['form_tokens'][$formName])) {
        $_SESSION['form_tokens'][$formName] = bin2hex(random_bytes(16));
    }
    return $_SESSION['form_tokens'][$formName];
}
function form_token_consume($formName, $submitted) {
    $expected = $_SESSION['form_tokens'][$formName] ?? null;
    unset($_SESSION['form_tokens'][$formName]);
    return $expected && is_string($submitted) && hash_equals($expected, $submitted);
}

// ---- CSV export ----
function csv_export($filename, $headers, $rows) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . preg_replace('/[^A-Za-z0-9_.-]/', '_', $filename) . '"');
    $out = fopen('php://output', 'w');
    fputcsv($out, $headers);
    foreach ($rows as $row) fputcsv($out, $row);
    fclose($out);
    exit;
}
