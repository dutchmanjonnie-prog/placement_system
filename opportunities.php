<?php require 'config.php'; require_role('student');
$search = trim($_GET['q'] ?? '');
$like = '%' . $search . '%';
$st = $pdo->prepare('SELECT o.*, c.name AS company, c.location,
  (SELECT COUNT(*) FROM applications x WHERE x.opportunity_id = o.id AND x.status = \'approved\') AS filled
  FROM opportunities o JOIN companies c ON c.id = o.company_id
  WHERE o.deadline >= CURDATE() AND (o.title LIKE ? OR o.field LIKE ? OR o.description LIKE ?)
  ORDER BY o.deadline');
$st->execute([$like, $like, $like]); $rows = $st->fetchAll();
$title = 'Opportunities'; include 'header.php'; ?>
<h1>Open opportunities</h1>
<form method="get" action="opportunities.php">
  <label for="q">Search</label>
  <input id="q" name="q" value="<?= e($search) ?>">
  <button type="submit">Search</button>
</form>
<?php if (!$rows): ?><p>No open opportunities found.</p><?php endif; ?>
<?php foreach ($rows as $o): ?>
<div class="card">
  <h3><?= e($o['title']) ?></h3>
  <p><?= e($o['company']) ?>, <?= e($o['location']) ?></p>
  <p><?= e($o['description']) ?></p>
  <p>Field: <?= e($o['field']) ?> | Slots: <?= (int)$o['filled'] ?> of <?= (int)$o['slots'] ?> filled |
     <?= (int)$o['duration_weeks'] ?> weeks | Deadline: <?= e($o['deadline']) ?></p>
  <a href="apply.php?id=<?= (int)$o['id'] ?>">Apply</a>
</div>
<?php endforeach; include 'footer.php'; ?>
