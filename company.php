<?php require 'config.php'; require_role('company');
$st = $pdo->prepare('SELECT id, name FROM companies WHERE user_id = ?');
$st->execute([$_SESSION['uid']]); $c = $st->fetch();
$q = $pdo->prepare('SELECT o.*,
  (SELECT COUNT(*) FROM applications a WHERE a.opportunity_id = o.id) AS applicants
  FROM opportunities o WHERE o.company_id = ? ORDER BY o.created_at DESC');
$q->execute([$c['id']]); $rows = $q->fetchAll();
$title = 'My opportunities'; include 'header.php'; ?>
<h1><?= e($c['name']) ?></h1>
<h2>My opportunities</h2>
<?php if (!$rows): ?><p>You have not posted any opportunity yet.</p><?php else: ?>
<table>
  <thead><tr><th>Title</th><th>Slots</th><th>Applicants</th><th>Deadline</th><th></th></tr></thead>
  <tbody>
<?php foreach ($rows as $o): ?>
    <tr><td><?= e($o['title']) ?></td><td><?= (int)$o['slots'] ?></td><td><?= (int)$o['applicants'] ?></td>
        <td><?= e($o['deadline']) ?></td><td><a href="applicants.php?id=<?= (int)$o['id'] ?>">View applicants</a></td></tr>
<?php endforeach; ?>
  </tbody>
</table>
<?php endif; ?>
<p><a href="post_opportunity.php">Post an opportunity</a></p>
<?php include 'footer.php'; ?>
