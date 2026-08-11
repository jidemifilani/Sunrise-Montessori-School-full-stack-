<?php
$page = 'fee-calculator'; $pageTitle = 'Fee Calculator';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/header.php';

$classLevels = $pdo->query("SELECT name FROM classes ORDER BY sort_order, name")->fetchAll(PDO::FETCH_COLUMN);
$sessions = $pdo->query("SELECT name FROM academic_sessions ORDER BY sort_order DESC")->fetchAll(PDO::FETCH_COLUMN);

$selectedClass = $_GET['class_level'] ?? '';
$selectedSession = $_GET['session'] ?? '';
$selectedTerms = $_GET['terms'] ?? [];
if (!is_array($selectedTerms)) $selectedTerms = [];

$lineItems = [];
$total = 0.0;
if ($selectedClass && $selectedSession && $selectedTerms) {
    $placeholders = implode(',', array_fill(0, count($selectedTerms), '?'));
    $st = $pdo->prepare("SELECT * FROM fee_items WHERE class_level = ? AND session = ? AND term IN ($placeholders)
        ORDER BY FIELD(term,'First','Second','Third'), description");
    $st->execute(array_merge([$selectedClass, $selectedSession], $selectedTerms));
    $lineItems = $st->fetchAll();
    foreach ($lineItems as $li) $total += (float)$li['amount'];
}
?>
<section class="page-hero"><h1>Fee Calculator</h1></section>
<section class="section"><div class="container" style="max-width:760px">
  <p class="section-sub">Estimate fees for a class, session and set of terms</p>
  <form method="get" class="form-grid">
    <div><label>Class</label><select name="class_level" required>
      <option value="">— Select —</option>
      <?php foreach ($classLevels as $c): ?>
        <option <?= $c === $selectedClass ? 'selected' : '' ?>><?= esc($c) ?></option>
      <?php endforeach; ?></select></div>
    <div><label>Session</label><select name="session" required>
      <option value="">— Select —</option>
      <?php foreach ($sessions as $s): ?>
        <option <?= $s === $selectedSession ? 'selected' : '' ?>><?= esc($s) ?></option>
      <?php endforeach; ?></select></div>
    <div class="full">
      <label>Terms</label>
      <div style="display:flex;gap:1.4rem;flex-wrap:wrap">
        <?php foreach (['First','Second','Third'] as $t): ?>
          <label style="font-weight:400;display:flex;gap:.4rem;align-items:center">
            <input type="checkbox" name="terms[]" value="<?= $t ?>" style="width:auto" <?= in_array($t, $selectedTerms, true) ? 'checked' : '' ?>> <?= $t ?> Term
          </label>
        <?php endforeach; ?>
      </div>
    </div>
    <div class="full"><button class="btn btn-accent" type="submit">Calculate</button></div>
  </form>

  <?php if ($selectedClass && $selectedSession && $selectedTerms): ?>
    <div class="panel" style="margin-top:2rem">
      <h3>Estimate for <?= esc($selectedClass) ?> — <?= esc($selectedSession) ?></h3>
      <?php if (!$lineItems): ?>
        <p style="color:#888;margin-top:1rem">No fee items published for that combination yet — please
          <a href="/contact.php">contact us</a> for the current figures.</p>
      <?php else: ?>
        <table class="table" style="margin-top:1rem">
          <tr><th>Term</th><th>Description</th><th>Amount</th></tr>
          <?php foreach ($lineItems as $li): ?>
          <tr><td><?= esc($li['term']) ?></td><td><?= esc($li['description']) ?></td><td><?= naira($li['amount']) ?></td></tr>
          <?php endforeach; ?>
          <tr><td colspan="2" style="font-weight:700;text-align:right">Total</td><td style="font-weight:700"><?= naira($total) ?></td></tr>
        </table>
      <?php endif; ?>
    </div>
  <?php endif; ?>
  <p style="text-align:center;margin-top:2.5rem;color:#888;font-size:.9rem">This is an estimate based on published fee items —
    see the full <a href="/fees.php">Fee Structure</a> or <a href="/admissions.php">start an application</a>.</p>
</div></section>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
