<?php
// Unauthenticated, no session needed — same lightweight pattern as healthz.php.
require_once __DIR__ . '/includes/config.php';
header('Content-Type: application/manifest+json');
echo json_encode([
    'name' => SCHOOL_NAME,
    'short_name' => SCHOOL_NAME,
    'description' => SCHOOL_TAGLINE,
    'start_url' => '/index.php',
    'scope' => '/',
    'display' => 'standalone',
    'background_color' => '#ffffff',
    'theme_color' => COLOR_PRIMARY,
    'icons' => [
        ['src' => '/' . SCHOOL_LOGO, 'sizes' => '300x300', 'type' => 'image/png', 'purpose' => 'any'],
    ],
], JSON_UNESCAPED_SLASHES);
