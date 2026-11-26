<?php require 'config.php';
$opps = $pdo->query('SELECT COUNT(*) FROM opportunities')->fetchColumn();
$studs = $pdo->query('SELECT COUNT(*) FROM students')->fetchColumn();
$placed = $pdo->query("SELECT COUNT(*) FROM applications WHERE status='approved'")->fetchColumn();
$title = 'Home'; include 'header.php'; ?>
<h1>Attachment and Internship Placement System</h1>
<p>Acacia College, Kitui County</p>
<div class="card">
  <p>Opportunities posted: <strong><?= (int)$opps ?></strong></p>
  <p>Students registered: <strong><?= (int)$studs ?></strong></p>
  <p>Students placed: <strong><?= (int)$placed ?></strong></p>
</div>
<?php include 'footer.php'; ?>
