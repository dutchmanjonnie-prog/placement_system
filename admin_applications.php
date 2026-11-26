<?php require 'config.php'; require_role('admin');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    try {
        $pdo->prepare('CALL decide_application(?,?,?,?)')->execute([
            (int)($_POST['application_id'] ?? 0), $_SESSION['uid'],
            $_POST['decision'] ?? '', trim($_POST['remarks'] ?? '')]);
        flash('Application ' . ($_POST['decision'] ?? '') . '.', 'ok');
    } catch (PDOException $e) { flash(db_message($e)); }
    header('Location: admin_applications.php'); exit;
}
$rows = $pdo->query("SELECT a.id, a.statement, s.full_name, s.admission_no, s.course, o.title, c.name AS company, o.slots,
  (SELECT COUNT(*) FROM applications x WHERE x.opportunity_id = o.id AND x.status = 'approved') AS filled
  FROM applications a JOIN students s ON s.id = a.student_id
  JOIN opportunities o ON o.id = a.opportunity_id JOIN companies c ON c.id = o.company_id
  WHERE a.status = 'pending' ORDER BY a.applied_at")->fetchAll();
$title = 'Applications'; include 'header.php'; ?>
<h1>Applications: pending</h1>
<?php if (!$rows): ?><p>No pending applications.</p><?php endif; ?>
<?php foreach ($rows as $r): ?>
<div class="card">
  <p><strong><?= e($r['full_name']) ?></strong> (<?= e($r['admission_no']) ?>, <?= e($r['course']) ?>)</p>
  <p><?= e($r['title']) ?> at <?= e($r['company']) ?> | Slots <?= (int)$r['filled'] ?> of <?= (int)$r['slots'] ?> filled</p>
  <p>Statement: <?= e($r['statement']) ?></p>
  <form method="post" action="admin_applications.php">
    <?= csrf_field() ?>
    <input type="hidden" name="application_id" value="<?= (int)$r['id'] ?>">
    <label for="remarks<?= (int)$r['id'] ?>">Remarks (optional)</label>
    <input id="remarks<?= (int)$r['id'] ?>" name="remarks" maxlength="255">
    <button type="submit" name="decision" value="approved">Approve</button>
    <button type="submit" name="decision" value="rejected">Reject</button>
  </form>
</div>
<?php endforeach; include 'footer.php'; ?>
