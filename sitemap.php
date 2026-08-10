<?php
// Dynamic so newly published news articles show up without a manual sitemap edit.
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/helpers.php';
header('Content-Type: application/xml; charset=utf-8');

$base = site_base_url();

$staticPages = [
    ['path' => '/index.php', 'priority' => '1.0'],
    ['path' => '/about.php', 'priority' => '0.8'],
    ['path' => '/leadership.php', 'priority' => '0.6'],
    ['path' => '/programmes.php', 'priority' => '0.9'],
    ['path' => '/admissions.php', 'priority' => '0.9'],
    ['path' => '/news.php', 'priority' => '0.7'],
    ['path' => '/gallery.php', 'priority' => '0.5'],
    ['path' => '/contact.php', 'priority' => '0.6'],
];

$news = $pdo->query("SELECT slug, published_at FROM news
    WHERE published_at IS NOT NULL AND deleted_at IS NULL ORDER BY published_at DESC")->fetchAll();

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
foreach ($staticPages as $p) {
    echo '  <url><loc>' . htmlspecialchars($base . $p['path'], ENT_XML1) . '</loc><priority>' . $p['priority'] . '</priority></url>' . "\n";
}
foreach ($news as $n) {
    $loc = $base . '/news-view.php?slug=' . rawurlencode($n['slug']);
    echo '  <url><loc>' . htmlspecialchars($loc, ENT_XML1) . '</loc>'
       . '<lastmod>' . date('Y-m-d', strtotime($n['published_at'])) . '</lastmod>'
       . '<priority>0.6</priority></url>' . "\n";
}
echo '</urlset>' . "\n";
