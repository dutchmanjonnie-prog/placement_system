<?php require 'config.php'; require_role('student');
$st = $pdo->prepare('SELECT id, full_name, admission_no FROM students WHERE user_id = ?');
$st->execute([$_SESSION['uid']]); $s = $st->fetch();
$q = $pdo->prepare('SELECT a.status, a.applied_at, o.title, c.name AS company
  FROM applications a JOIN opportunities o ON o.id = a.opportunity_id
  JOIN companies c ON c.id = o.company_id WHERE a.student_id = ? ORDER BY a.applied_at DESC');
$q->execute([$s['id']]); $apps = $q->fetchAll();
$title = 'My applications'; include 'header.php'; ?>
<h1>Welcome, <?= e($s['full_name']) ?></h1>
<p>Admission number: <?= e($s['admission_no']) ?></p>
<h2>My applications</h2>
<?php if (!$apps): ?><p>You have not applied yet. <a href="opportunities.php">Browse opportunities</a>.</p>
<?php else: ?>
<table>
  <thead><tr><th>Opportunity</th><th>Company</th><th>Applied</th><th>Status</th></tr></thead>
  <tbody>
<?php foreach ($apps as $a): ?>
    <tr><td><?= e($a['title']) ?></td><td><?= e($a['company']) ?></td><td><?= e($a['applied_at']) ?></td>
        <td><span class="badge"><?= e(ucfirst($a['status'])) ?></span></td></tr>
<?php endforeach; ?>
  </tbody>
</table>
<?php endif; include 'footer.php'; ?>
