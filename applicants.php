<?php require 'config.php'; require_role('company');
$st = $pdo->prepare('SELECT id FROM companies WHERE user_id = ?');
$st->execute([$_SESSION['uid']]); $cid = $st->fetchColumn();
$st = $pdo->prepare('SELECT * FROM opportunities WHERE id = ? AND company_id = ?');
$st->execute([(int)($_GET['id'] ?? 0), $cid]); $o = $st->fetch();
if (!$o) { include '404.php'; exit; }
$q = $pdo->prepare('SELECT s.full_name, s.admission_no, s.course, a.statement, a.status
  FROM applications a JOIN students s ON s.id = a.student_id WHERE a.opportunity_id = ? ORDER BY a.applied_at');
$q->execute([$o['id']]); $rows = $q->fetchAll();
$title = 'Applicants'; include 'header.php'; ?>
<h1>Applicants: <?= e($o['title']) ?></h1>
<?php if (!$rows): ?><p>No applicants yet.</p><?php else: ?>
<table>
  <thead><tr><th>Name</th><th>Admission no.</th><th>Course</th><th>Statement</th><th>Status</th></tr></thead>
  <tbody>
<?php foreach ($rows as $r): ?>
    <tr><td><?= e($r['full_name']) ?></td><td><?= e($r['admission_no']) ?></td><td><?= e($r['course']) ?></td>
        <td><?= e($r['statement']) ?></td><td><span class="badge"><?= e(ucfirst($r['status'])) ?></span></td></tr>
<?php endforeach; ?>
  </tbody>
</table>
<?php endif; ?>
<p><a href="company.php">Back</a></p>
<?php include 'footer.php'; ?>
