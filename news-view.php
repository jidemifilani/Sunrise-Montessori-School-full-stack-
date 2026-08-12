<?php
$page = 'news';
require_once __DIR__ . '/includes/auth.php';
$st = $pdo->prepare("SELECT * FROM news WHERE slug = ? AND published_at IS NOT NULL AND deleted_at IS NULL");
$st->execute([$_GET['slug'] ?? '']);
$n = $st->fetch();
if (!$n) { http_response_code(404); exit('Article not found.'); }
$pageTitle = $n['title'];
$ogDescription = mb_substr(strip_tags($n['body']), 0, 200);
if ($n['image']) $ogImage = site_base_url() . '/' . $n['image'];
require_once __DIR__ . '/includes/header.php';
?>
<section class="page-hero"><h1><?= esc($n['title']) ?></h1></section>
<section class="section"><div class="container" style="max-width:820px">
  <small style="color:#888"><?= date('j F Y', strtotime($n['published_at'])) ?></small>
  <?php if ($n['image']): ?><img src="/<?= esc($n['image']) ?>" alt="<?= esc($n['title']) ?>" style="border-radius:8px;margin:1.2rem 0"><?php endif; ?>
  <div style="margin-top:1.2rem"><?= nl2br(esc($n['body'])) ?></div>

  <?php $shareUrl = current_url(); $shareText = rawurlencode($n['title']); $shareUrlEnc = rawurlencode($shareUrl); ?>
  <div class="share-bar">
    <span>Share:</span>
    <a href="https://wa.me/?text=<?= $shareText ?>%20<?= $shareUrlEnc ?>" target="_blank" rel="noopener" aria-label="Share on WhatsApp">WhatsApp</a>
    <a href="https://www.facebook.com/sharer/sharer.php?u=<?= $shareUrlEnc ?>" target="_blank" rel="noopener" aria-label="Share on Facebook">Facebook</a>
    <a href="https://twitter.com/intent/tweet?text=<?= $shareText ?>&amp;url=<?= $shareUrlEnc ?>" target="_blank" rel="noopener" aria-label="Share on X">X</a>
    <button type="button" class="copy-link-btn" data-url="<?= esc($shareUrl) ?>">Copy Link</button>
  </div>

  <p style="margin-top:2rem"><a href="/news.php">&larr; Back to News</a></p>
</div></section>
<script type="application/ld+json"><?= json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'NewsArticle',
    'headline' => $n['title'],
    'datePublished' => date('c', strtotime($n['published_at'])),
    'dateModified' => date('c', strtotime($n['published_at'])),
    'image' => $n['image'] ? [site_base_url() . '/' . $n['image']] : [],
    'author' => ['@type' => 'Organization', 'name' => SCHOOL_NAME],
    'publisher' => [
        '@type' => 'Organization',
        'name' => SCHOOL_NAME,
        'logo' => ['@type' => 'ImageObject', 'url' => site_base_url() . '/' . site_logo($pdo)],
    ],
    'mainEntityOfPage' => current_url(),
], JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?></script>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
