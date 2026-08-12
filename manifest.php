<?php
// Unauthenticated, no session needed — same lightweight pattern as healthz.php.
// Still needs $pdo (via db.php) to read any admin-set logo/theme color override.
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/site.php';
header('Content-Type: application/manifest+json');
echo json_encode([
    'name' => SCHOOL_NAME,
    'short_name' => SCHOOL_NAME,
    'description' => SCHOOL_TAGLINE,
    'start_url' => '/index.php',
    'scope' => '/',
    'display' => 'standalone',
    'background_color' => '#ffffff',
    'theme_color' => site_color($pdo, 'primary'),
    'icons' => [
        ['src' => '/' . site_logo($pdo), 'sizes' => '300x300', 'type' => 'image/png', 'purpose' => 'any'],
    ],
], JSON_UNESCAPED_SLASHES);
