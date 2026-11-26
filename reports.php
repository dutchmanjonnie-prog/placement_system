<?php require 'config.php'; require_role('admin');
$placed = $pdo->query('SELECT * FROM report_placed_students')->fetchAll();
$pending = $pdo->query('SELECT * FROM report_pending')->fetchAll();
$fill = $pdo->query('SELECT * FROM report_fill_rate')->fetchAll();
$title = 'Reports'; include 'header.php'; ?>
<h1>Placement reports</h1>
<p>Generated: <?= e(date('Y-m-d')) ?> <button type="button" onclick="window.print()">Print</button></p>
<h2>Placed students</h2>
<table><thead><tr><th>Student</th><th>Admission no.</th><th>Course</th><th>Placement</th><th>Company</th><th>Weeks</th></tr></thead><tbody>
<?php foreach ($placed as $r): ?><tr><td><?= e($r['full_name']) ?></td><td><?= e($r['admission_no']) ?></td><td><?= e($r['course']) ?></td><td><?= e($r['title']) ?></td><td><?= e($r['company']) ?></td><td><?= (int)$r['duration_weeks'] ?></td></tr><?php endforeach; ?>
</tbody></table>
<h2>Pending applications</h2>
<table><thead><tr><th>Student</th><th>Admission no.</th><th>Opportunity</th><th>Company</th><th>Applied</th></tr></thead><tbody>
<?php foreach ($pending as $r): ?><tr><td><?= e($r['full_name']) ?></td><td><?= e($r['admission_no']) ?></td><td><?= e($r['title']) ?></td><td><?= e($r['company']) ?></td><td><?= e($r['applied_at']) ?></td></tr><?php endforeach; ?>
</tbody></table>
<h2>Opportunities and fill rate</h2>
<table><thead><tr><th>Title</th><th>Company</th><th>Filled</th><th>Slots</th><th>Deadline</th></tr></thead><tbody>
<?php foreach ($fill as $r): ?><tr><td><?= e($r['title']) ?></td><td><?= e($r['company']) ?></td><td><?= (int)$r['filled'] ?></td><td><?= (int)$r['slots'] ?></td><td><?= e($r['deadline']) ?></td></tr><?php endforeach; ?>
</tbody></table>
<?php include 'footer.php'; ?>
