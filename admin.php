<?php require 'config.php'; require_role('admin');
$n = function ($sql) use ($pdo) { return (int)$pdo->query($sql)->fetchColumn(); };
$unverified = $n('SELECT COUNT(*) FROM users WHERE verified = 0');
$pending = $n("SELECT COUNT(*) FROM applications WHERE status = 'pending'");
$approved = $n("SELECT COUNT(*) FROM applications WHERE status = 'approved'");
$rejected = $n("SELECT COUNT(*) FROM applications WHERE status = 'rejected'");
$opps = $n('SELECT COUNT(*) FROM opportunities');
$title = 'Administrator dashboard'; include 'header.php'; ?>
<h1>Administrator dashboard</h1>
<div class="stats">
  <div class="stat"><span class="number"><?= $unverified ?></span><span class="label">Accounts to verify</span></div>
  <div class="stat"><span class="number"><?= $pending ?></span><span class="label">Pending applications</span></div>
  <div class="stat"><span class="number"><?= $approved ?></span><span class="label">Approved placements</span></div>
  <div class="stat"><span class="number"><?= $rejected ?></span><span class="label">Rejected</span></div>
  <div class="stat"><span class="number"><?= $opps ?></span><span class="label">Opportunities</span></div>
</div>
<p><a href="admin_users.php">Verify accounts</a> | <a href="admin_applications.php">Applications</a> | <a href="reports.php">Reports</a></p>
<?php include 'footer.php'; ?>
