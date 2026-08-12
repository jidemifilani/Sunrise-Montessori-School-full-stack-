<?php
// Lightweight smoke test for the key site flows. Safe to run repeatedly against a
// LIVE site on a schedule — it only checks status codes/headers of GET requests and
// confirms that protections correctly REJECT bad input. It deliberately never logs in
// (repeated failed attempts would trip the account lockout) and never submits a real
// application/enquiry (would pollute production data).
//
// Usage: php tests/smoke.php [base_url]
//   php tests/smoke.php http://localhost:8000
//   php tests/smoke.php https://yourschool.com

if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    exit("Run from the command line: php tests/smoke.php [base_url]\n");
}

$base = rtrim($argv[1] ?? 'http://localhost:8000', '/');
$pass = 0;
$fail = 0;

function check($label, $cond) {
    global $pass, $fail;
    if ($cond) { echo "  PASS  $label\n"; $pass++; }
    else { echo "  FAIL  $label\n"; $fail++; }
}

function http_get($url, &$headers = '') {
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_TIMEOUT => 15]);
    $res = curl_exec($ch);
    if ($res === false) { $headers = ''; return [0, '']; }
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    $headers = substr($res, 0, $headerSize);
    curl_close($ch);
    return [$code, substr($res, $headerSize)];
}

function http_post($url, $fields) {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => http_build_query($fields), CURLOPT_TIMEOUT => 15,
    ]);
    curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return $code;
}

echo "Smoke testing $base\n\n";

echo "Public pages return 200:\n";
foreach (['index.php', 'about.php', 'programmes.php', 'admissions.php', 'contact.php',
          'news.php', 'gallery.php', 'leadership.php', 'login.php', 'privacy.php',
          'robots.txt', 'sitemap.php', 'clubs.php', 'documents.php', 'search.php',
          'forgot-password.php', 'calendar.php', 'healthz.php', 'tour.php', 'fees.php', 'faq.php',
          'events.php', 'team.php', 'admission-process.php', 'term-dates.php', 'uniform.php',
          'resources.php', 'fee-calculator.php', 'careers.php', 'testimonials.php', 'campus-map.php',
          'policies.php', 'prospectus.php', 'manifest.php', 'offline.html', 'sw.js'] as $p) {
    [$code] = http_get("$base/$p");
    check($p, $code === 200);
}

echo "\nProtected pages redirect without a session:\n";
foreach (['admin/index.php', 'admin/attendance.php', 'admin/curriculum.php', 'admin/class-teachers.php',
          'admin/classes.php', 'admin/results-bulk.php', 'admin/clubs.php', 'admin/club-activities.php',
          'admin/pages.php', 'admin/documents.php', 'admin/data-requests.php', 'admin/site-settings.php',
          'admin/tour-requests.php', 'admin/faqs.php', 'admin/newsletter.php',
          'admin/staff-directory.php', 'admin/term-dates.php', 'admin/site-alerts.php',
          'admin/uniform-items.php', 'admin/resources.php', 'admin/class-capacity.php',
          'admin/careers.php', 'admin/job-applications.php', 'admin/testimonials.php',
          'portal/index.php', 'portal/attendance.php', 'portal/curriculum.php', 'portal/privacy-requests.php',
          'report-card.php', 'receipt.php'] as $p) {
    [$code] = http_get("$base/$p");
    check($p, $code === 302);
}

echo "\nSecurity headers present on the homepage:\n";
http_get("$base/index.php", $headers);
check('X-Content-Type-Options: nosniff', stripos($headers, 'X-Content-Type-Options: nosniff') !== false);
check('X-Frame-Options present', stripos($headers, 'X-Frame-Options:') !== false);
check('Content-Security-Policy present', stripos($headers, 'Content-Security-Policy:') !== false);

echo "\nDirect access to protected includes is blocked:\n";
foreach (['includes/config.php', 'includes/db.php', 'includes/auth.php',
          'includes/helpers.php', 'includes/header.php', 'includes/footer.php'] as $p) {
    [$code] = http_get("$base/$p");
    check($p, $code === 403);
}

echo "\nForm/API protections reject bad input without touching the database:\n";
check('contact.php rejects a forged CSRF token',
    http_post("$base/contact.php", ['name' => 'x', 'email' => 'x@example.com', 'message' => 'x', 'csrf' => 'forged']) === 403);
check('payment/webhook.php rejects an unsigned request',
    http_post("$base/payment/webhook.php", ['event' => 'charge.success']) === 401);

echo "\n" . ($fail === 0 ? "All $pass checks passed.\n" : "$fail check(s) FAILED, $pass passed.\n");
exit($fail === 0 ? 0 : 1);