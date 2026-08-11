<?php
$page = 'campus-map'; $pageTitle = 'Campus Map';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/header.php';

$spots = [
    ['id' => 'toddler', 'label' => 'Toddler Community', 'area' => '1 / 1 / 3 / 3', 'desc' => 'Home-like classrooms scaled to toddler size, with low shelves and child-height sinks.'],
    ['id' => 'primary', 'label' => 'Primary — Casa', 'area' => '1 / 3 / 3 / 5', 'desc' => 'The classic Montessori classroom, furnished with iconic materials like the Pink Tower and Golden Beads.'],
    ['id' => 'elementary', 'label' => 'Elementary', 'area' => '1 / 5 / 3 / 7', 'desc' => 'A room built for big questions — reference materials, research corners and space for group projects.'],
    ['id' => 'hall', 'label' => 'Main Hall', 'area' => '3 / 1 / 4 / 3', 'desc' => 'Used for assemblies, orientation sessions and school events.'],
    ['id' => 'garden', 'label' => 'School Garden', 'area' => '3 / 3 / 4 / 5', 'desc' => 'Outdoor beds tended daily by the children — planting, watering and harvesting.'],
    ['id' => 'office', 'label' => 'School Office', 'area' => '3 / 5 / 4 / 7', 'desc' => 'Reception, admissions enquiries and the school administration team.'],
];
?>
<section class="page-hero"><h1>Campus Map</h1></section>
<section class="section"><div class="container" style="max-width:960px">
  <p class="section-sub">Click a room to learn more &mdash; a schematic layout of our campus</p>
  <div class="campus-map-wrap">
    <div class="campus-map-grid" id="campusMap">
      <?php foreach ($spots as $s): ?>
        <button type="button" class="campus-spot" style="grid-area:<?= esc($s['area']) ?>"
          data-spot="<?= esc($s['id']) ?>" aria-label="<?= esc($s['label']) ?>"><?= esc($s['label']) ?></button>
      <?php endforeach; ?>
    </div>
    <div class="campus-map-info" id="campusMapInfo">
      <p style="color:#888">Select a room on the map to see details here.</p>
    </div>
  </div>
  <script type="application/json" id="campusMapData"><?= json_encode(array_combine(
      array_column($spots, 'id'),
      array_map(fn($s) => ['label' => $s['label'], 'desc' => $s['desc']], $spots)
  ), JSON_HEX_TAG) ?></script>
  <p style="text-align:center;margin-top:2.5rem"><a class="btn btn-accent" href="/tour.php">Book a Campus Tour to Visit in Person</a></p>
</div></section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
