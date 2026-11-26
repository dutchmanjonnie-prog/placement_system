<?php require 'config.php'; require_role('student');
$oid = (int)($_GET['id'] ?? $_POST['opportunity_id'] ?? 0);
$st = $pdo->prepare('SELECT o.*, c.name AS company, c.location FROM opportunities o
  JOIN companies c ON c.id = o.company_id WHERE o.id = ?');
$st->execute([$oid]); $o = $st->fetch();
if (!$o) { include '404.php'; exit; }
$st = $pdo->prepare('SELECT id FROM students WHERE user_id = ?');
$st->execute([$_SESSION['uid']]); $sid = $st->fetchColumn();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $statement = trim($_POST['statement'] ?? '');
    try {
        $pdo->prepare('INSERT INTO applications (student_id, opportunity_id, statement) VALUES (?,?,?)')
            ->execute([$sid, $oid, $statement]);
        flash('Application submitted.', 'ok');
        header('Location: student.php'); exit;
    } catch (PDOException $e) {
        http_response_code(400); flash(db_message($e));
    }
}
$title = 'Apply'; include 'header.php'; ?>
<h1>Apply: <?= e($o['title']) ?></h1>
<p><?= e($o['company']) ?>, <?= e($o['location']) ?> | Deadline: <?= e($o['deadline']) ?></p>
<form method="post" action="apply.php?id=<?= (int)$oid ?>">
  <?= csrf_field() ?>
  <input type="hidden" name="opportunity_id" value="<?= (int)$oid ?>">
  <label for="statement">Why are you suited for this placement?</label>
  <textarea id="statement" name="statement" rows="5" minlength="20" maxlength="1000" required><?= e($_POST['statement'] ?? '') ?></textarea>
  <p class="hint">Minimum 20 characters</p>
  <button type="submit">Submit application</button>
  <a href="opportunities.php">Cancel</a>
</form>
<?php include 'footer.php'; ?>
