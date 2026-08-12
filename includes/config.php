<?php
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(403);
    exit('Direct access not permitted.');
}
/* ============================================================
   CENTRAL CONFIG — edit this ONE file to brand & deploy the site
   ============================================================ */

// ---- Load .env (if present) into getenv(), without overriding real env vars ----
$envPath = __DIR__ . '/../.env';
if (is_file($envPath)) {
    foreach (file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) continue;
        [$k, $v] = explode('=', $line, 2);
        $k = trim($k); $v = trim($v);
        if (strlen($v) >= 2 && (($v[0] === '"' && substr($v, -1) === '"') || ($v[0] === "'" && substr($v, -1) === "'"))) {
            $v = substr($v, 1, -1);
        }
        if (getenv($k) === false) putenv("$k=$v");
    }
}
function env($key, $default = null) {
    $v = getenv($key);
    return $v === false ? $default : $v;
}

// Registers a global exception/error/fatal handler so visitors see a friendly page
// instead of a raw PHP stack trace. Needs env() above for the APP_DEBUG lookup.
require_once __DIR__ . '/errors.php';

// ---- School branding (replace with your real details) ----
define('SCHOOL_NAME',    'Sunrise Montessori School');
define('SCHOOL_TAGLINE', 'Nurturing Independent Minds, the Montessori Way');
define('SCHOOL_LOGO',    'assets/img/logo.png');       // upload your logo here
define('SCHOOL_EMAIL',   'info@yourschool.com');
define('SCHOOL_PHONE',   '+234 800 000 0000');
define('SCHOOL_ADDRESS', 'Plot 1, Example Crescent, Abuja, Nigeria');
define('ADMIN_NOTIFY_EMAIL', 'admissions@yourschool.com'); // receives form alerts
define('ADMIN_NOTIFY_PHONE', env('ADMIN_NOTIFY_PHONE', '')); // optional — SMS alerts too (needs SMS_API_KEY in .env)

// ---- Brand colours (used as CSS variables site-wide) ----
define('COLOR_PRIMARY', '#1F3D2B');  // deep green
define('COLOR_ACCENT',  '#C9A227');  // gold
define('COLOR_DARK',    '#14261C');

// ---- Social links ----
define('SOCIAL_FACEBOOK',  '#');
define('SOCIAL_INSTAGRAM', '#');
define('SOCIAL_LINKEDIN',  '#');

// ---- Database (override via .env — see .env.example) ----
define('DB_HOST', env('DB_HOST', 'localhost'));
define('DB_NAME', env('DB_NAME', 'montessori_db'));
define('DB_USER', env('DB_USER', 'root'));
define('DB_PASS', env('DB_PASS', ''));

// ---- Paystack (get keys at dashboard.paystack.com; override via .env) ----
define('PAYSTACK_PUBLIC_KEY', env('PAYSTACK_PUBLIC_KEY', 'pk_test_xxxxxxxxxxxx'));
define('PAYSTACK_SECRET_KEY', env('PAYSTACK_SECRET_KEY', 'sk_test_xxxxxxxxxxxx'));

// ---- Security ----
// When true, admin accounts are forced into 2FA setup (see includes/auth.php)
// before they can reach any admin page. Flip to false to pause the requirement
// without touching the enforcement code — flip back to true to re-enable it.
define('REQUIRE_ADMIN_2FA', false);

// ---- Site ----
define('BASE_URL', ''); // e.g. https://yourschool.com (no trailing slash)
date_default_timezone_set('Africa/Lagos');
