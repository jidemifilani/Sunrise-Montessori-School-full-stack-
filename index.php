<?php
$page = 'home'; $pageTitle = 'Home';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/header.php';
$latestNews = [];
try {
  $latestNews = $pdo->query("SELECT * FROM news WHERE published_at IS NOT NULL AND deleted_at IS NULL ORDER BY published_at DESC LIMIT 3")->fetchAll();
} catch (Exception $e) {}

// Admin-managed hero slider (Admin -> Site Settings). Falls back to the site's
// original 4 static images if the table is ever emptied out entirely.
$heroSlides = $pdo->query("SELECT image_path FROM hero_slides ORDER BY sort_order, id")->fetchAll(PDO::FETCH_COLUMN);
if (!$heroSlides) {
    $heroSlides = ['assets/img/hero.jpg', 'assets/img/programme-toddler.jpg', 'assets/img/programme-primary.jpg', 'assets/img/programme-elementary.jpg'];
}

$imgToddler = site_image($pdo, 'programme_toddler', 'assets/img/programme-toddler.jpg');
$imgPrimary = site_image($pdo, 'programme_primary', 'assets/img/programme-primary.jpg');
$imgElementary = site_image($pdo, 'programme_elementary', 'assets/img/programme-elementary.jpg');
?>
<section class="hero">
  <div class="hero-slides">
    <?php foreach ($heroSlides as $i => $slide): ?>
      <div class="hero-slide<?= $i === 0 ? ' active' : '' ?>" style="background-image:url('<?= asset_url($slide) ?>')"></div>
    <?php endforeach; ?>
    <!-- To add a real video slide once you have one:
    <div class="hero-slide"><video src="/assets/video/campus-tour.mp4" autoplay muted loop playsinline poster="<?= asset_url('assets/img/hero.jpg') ?>"></video></div>
    -->
  </div>
  <div class="hero-inner">
    <h1><?= esc(SCHOOL_NAME) ?></h1>
    <p><?= esc(SCHOOL_TAGLINE) ?> — <?= esc(pc($pdo, 'home', 'hero_subtitle')) ?></p>
    <a href="/admissions.php" class="btn btn-accent">Apply for Admission</a>
    <a href="/programmes.php" class="btn btn-outline">Explore Programmes</a>
  </div>
  <div class="hero-dots">
    <?php foreach ($heroSlides as $i => $slide): ?>
      <button class="hero-dot<?= $i === 0 ? ' active' : '' ?>" aria-label="Slide <?= $i + 1 ?>"></button>
    <?php endforeach; ?>
  </div>
</section>

<section class="section">
  <div class="container">
    <h2 class="section-title">Our Programmes</h2>
    <p class="section-sub">Prepared environments for every stage of childhood</p>
    <div class="cards">
      <div class="card"><div class="card-img" style="background-image:url('<?= asset_url($imgToddler) ?>')"></div>
        <div class="card-body"><span class="age">18 months – 3 years</span>
          <h3>Toddler Community</h3>
          <p>A gentle first environment fostering independence, language and movement.</p></div></div>
      <div class="card"><div class="card-img" style="background-image:url('<?= asset_url($imgPrimary) ?>')"></div>
        <div class="card-body"><span class="age">3 – 6 years</span>
          <h3>Primary (Casa dei Bambini)</h3>
          <p>Practical life, sensorial learning, early literacy and numeracy with Montessori materials.</p></div></div>
      <div class="card"><div class="card-img" style="background-image:url('<?= asset_url($imgElementary) ?>')"></div>
        <div class="card-body"><span class="age">6 – 12 years</span>
          <h3>Elementary</h3>
          <p>Cosmic education — big ideas, research projects and collaborative learning.</p></div></div>
    </div>
  </div>
</section>

<section class="section alt">
  <div class="container">
    <h2 class="section-title">Our Environment &amp; Classes</h2>
    <p class="section-sub">Step inside a prepared Montessori environment</p>
    <div class="tabs">
      <div class="tab-nav" role="tablist">
        <button class="tab-btn active" data-tab="tab-toddler" role="tab" aria-selected="true">Toddler Community</button>
        <button class="tab-btn" data-tab="tab-primary" role="tab" aria-selected="false">Primary (Casa)</button>
        <button class="tab-btn" data-tab="tab-elementary" role="tab" aria-selected="false">Elementary</button>
        <button class="tab-btn" data-tab="tab-outdoor" role="tab" aria-selected="false">Outdoor &amp; Garden</button>
        <button class="tab-btn" data-tab="tab-day" role="tab" aria-selected="false">A Typical Day</button>
      </div>
      <div class="tab-panels">
        <div class="tab-panel active" id="tab-toddler">
          <div class="tab-media" style="background-image:url('<?= asset_url($imgToddler) ?>')"></div>
          <div class="tab-text">
            <h3>Toddler Community</h3>
            <p>Scaled entirely to a toddler's size, this room is furnished with low shelves,
               child-height sinks and small, real tools. Everything invites a child to do things
               for themselves — pour their own water, wash a table, put away their own coat —
               in a calm, home-like space with a generous adult-to-child ratio.</p>
          </div>
        </div>
        <div class="tab-panel" id="tab-primary">
          <div class="tab-media" style="background-image:url('<?= asset_url($imgPrimary) ?>')"></div>
          <div class="tab-text">
            <h3>Primary — Casa dei Bambini</h3>
            <p>The classic Montessori classroom, with iconic materials like the Pink Tower and
               Golden Beads displayed at child height on open shelves. Children move freely
               between practical life, sensorial, language and mathematics areas, choosing
               their own work during long, uninterrupted work cycles.</p>
          </div>
        </div>
        <div class="tab-panel" id="tab-elementary">
          <div class="tab-media" style="background-image:url('<?= asset_url($imgElementary) ?>')"></div>
          <div class="tab-text">
            <h3>Elementary</h3>
            <p>A room built for big questions: reference materials, research corners and space
               for collaborative "going-out" projects. Mixed-age groupings mean older children
               mentor younger ones, and the walls fill up with the class's own research on
               everything from the solar system to ancient civilisations.</p>
          </div>
        </div>
        <div class="tab-panel" id="tab-outdoor">
          <div class="tab-media tab-media-icon"><span>🌱</span></div>
          <div class="tab-text">
            <h3>Outdoor &amp; Garden Time</h3>
            <p>Every class spends part of each day outdoors — tending the school garden,
               observing insects and seasons change, and moving freely in the fresh air.
               Outdoor time is treated as core curriculum, not a break from it: it builds
               gross motor skill, care for living things, and quiet observation.</p>
          </div>
        </div>
        <div class="tab-panel" id="tab-day">
          <div class="tab-media tab-media-icon"><span>🕒</span></div>
          <div class="tab-text">
            <h3>A Typical Day</h3>
            <ul class="timeline">
              <li>7:45 – Arrival &amp; settling in</li>
              <li>8:15 – Uninterrupted work cycle</li>
              <li>10:30 – Outdoor &amp; garden time</li>
              <li>11:15 – Practical life &amp; group lesson</li>
              <li>12:30 – Lunch &amp; rest (younger classes)</li>
              <li>1:30 – Afternoon work cycle / clubs</li>
              <li>2:45 – Closing circle &amp; dismissal</li>
            </ul>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="section">
  <div class="container">
    <h2 class="section-title">Why Families Choose Us</h2>
    <p class="section-sub">What makes a Montessori education different</p>
    <div class="cards">
      <div class="why-card"><span class="why-icon">🌱</span><h3>Child-Led Learning</h3>
        <p>Children choose meaningful work at their own pace, building real independence.</p></div>
      <div class="why-card"><span class="why-icon">👩‍🏫</span><h3>Trained Guides</h3>
        <p>Every classroom is led by an AMI/AMS-trained Montessori guide.</p></div>
      <div class="why-card"><span class="why-icon">🧩</span><h3>Hands-On Materials</h3>
        <p>Purpose-built Montessori materials make abstract ideas concrete.</p></div>
      <div class="why-card"><span class="why-icon">🤝</span><h3>Community &amp; Respect</h3>
        <p>Mixed-age classrooms build empathy, leadership and mutual respect.</p></div>
    </div>
  </div>
</section>

<section class="section alt">
  <div class="container stats">
    <div><div class="num" data-count-to="8" data-prefix="1:">1:0</div><p>Guide-to-child ratio</p></div>
    <div><div class="num" data-count-to="100" data-suffix="%">0%</div><p>Montessori-trained guides</p></div>
    <div><div class="num" data-count-to="3">0</div><p>Prepared environments</p></div>
    <div><div class="num" data-count-to="12" data-suffix="+">0+</div><p>Years of excellence</p></div>
  </div>
</section>

<section class="section">
  <div class="container">
    <h2 class="section-title">What Our Families Say</h2>
    <p class="section-sub">Illustrative testimonials — replace with real parent quotes via the admin CMS</p>
    <div class="cards">
      <div class="testimonial">
        <p>"My daughter has blossomed since joining the Toddler Community — she dresses
           herself, sets the table, and asks endless questions."</p>
        <strong>Parent, Toddler Community</strong></div>
      <div class="testimonial">
        <p>"The mixed-age classroom means my son learns as much from teaching younger
           children as he does from the guides themselves."</p>
        <strong>Parent, Elementary</strong></div>
      <div class="testimonial">
        <p>"Visiting the Casa classroom, you can feel the calm concentration. It's exactly
           what we hoped Montessori would be."</p>
        <strong>Parent, Primary</strong></div>
    </div>
  </div>
</section>

<?php if ($latestNews): ?>
<section class="section">
  <div class="container">
    <h2 class="section-title">Latest News</h2>
    <p class="section-sub">What's happening at <?= esc(SCHOOL_NAME) ?></p>
    <?php foreach ($latestNews as $n): ?>
      <div class="news-item">
        <h3><a href="/news-view.php?slug=<?= esc($n['slug']) ?>"><?= esc($n['title']) ?></a></h3>
        <small><?= date('j M Y', strtotime($n['published_at'])) ?></small>
      </div>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
