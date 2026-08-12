<?php
if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(403);
    exit('Direct access not permitted.');
}

// Admin-editable branding (logo + theme colors), overriding the SCHOOL_LOGO/COLOR_*
// constants in includes/config.php. See admin/site-settings.php.
function site_settings(PDO $pdo) {
    static $settings = null;
    if ($settings === null) {
        $settings = $pdo->query("SELECT * FROM site_settings WHERE id = 1")->fetch() ?: [];
    }
    return $settings;
}

function site_logo(PDO $pdo) {
    $s = site_settings($pdo);
    return !empty($s['logo_path']) ? $s['logo_path'] : SCHOOL_LOGO;
}

// $which is 'primary', 'accent' or 'dark'.
function site_color(PDO $pdo, $which) {
    $map = ['primary' => ['color_primary', 'COLOR_PRIMARY'], 'accent' => ['color_accent', 'COLOR_ACCENT'], 'dark' => ['color_dark', 'COLOR_DARK']];
    [$col, $const] = $map[$which];
    $s = site_settings($pdo);
    return !empty($s[$col]) ? $s[$col] : constant($const);
}

// A single named content image (e.g. 'programme_toddler'), falling back to $default
// (the site's original static asset path) when the admin hasn't replaced it.
function site_image(PDO $pdo, $key, $default) {
    static $cache = [];
    if (!array_key_exists($key, $cache)) {
        $st = $pdo->prepare("SELECT image_path FROM site_images WHERE img_key = ?");
        $st->execute([$key]);
        $path = $st->fetchColumn();
        $cache[$key] = $path ?: $default;
    }
    return $cache[$key];
}
