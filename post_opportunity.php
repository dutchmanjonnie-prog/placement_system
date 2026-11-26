<?php require 'config.php'; require_role('company');
$st = $pdo->prepare('SELECT id FROM companies WHERE user_id = ?');
$st->execute([$_SESSION['uid']]); $cid = $st->fetchColumn();
$fields = ['Software', 'Networking', 'Support', 'Databases', 'Other'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $t = trim($_POST['title'] ?? ''); $f = $_POST['field'] ?? ''; $d = trim($_POST['description'] ?? '');
    $slots = (int)($_POST['slots'] ?? 0); $weeks = (int)($_POST['duration_weeks'] ?? 0); $dl = $_POST['deadline'] ?? '';
    $err = null;
    if ($t === '' || $d === '' || !in_array($f, $fields, true) || $dl === '') $err = 'Fill in all required fields.';
    elseif ($slots < 1) $err = 'Number of slots must be 1 or more.';
    elseif ($weeks < 1) $err = 'Duration must be at least 1 week.';
    if (!$err) {
        try {
            $pdo->prepare('INSERT INTO opportunities (company_id, title, description, field, slots, duration_weeks, deadline) VALUES (?,?,?,?,?,?,?)')
                ->execute([$cid, $t, $d, $f, $slots, $weeks, $dl]);
            flash('Opportunity posted.', 'ok'); header('Location: company.php'); exit;
        } catch (PDOException $e) { $err = db_message($e); }
    }
    http_response_code(400); flash($err);
}
$title = 'Post opportunity'; include 'header.php'; ?>
<h1>Post an opportunity</h1>
<form method="post" action="post_opportunity.php">
  <?= csrf_field() ?>
  <label for="title">Title</label>
  <input id="title" name="title" maxlength="150" value="<?= e($_POST['title'] ?? '') ?>" required>
  <label for="field">Field</label>
  <select id="field" name="field" required>
<?php foreach ($fields as $f): ?>
    <option<?= (($_POST['field'] ?? '') === $f) ? ' selected' : '' ?>><?= e($f) ?></option>
<?php endforeach; ?>
  </select>
  <label for="description">Description</label>
  <textarea id="description" name="description" maxlength="1000" required><?= e($_POST['description'] ?? '') ?></textarea>
  <label for="slots">Number of slots</label>
  <input id="slots" name="slots" type="number" min="1" max="999" value="<?= e($_POST['slots'] ?? '1') ?>" required>
  <label for="duration_weeks">Duration (weeks)</label>
  <input id="duration_weeks" name="duration_weeks" type="number" min="1" value="<?= e($_POST['duration_weeks'] ?? '12') ?>" required>
  <label for="deadline">Application deadline</label>
  <input id="deadline" name="deadline" type="date" value="<?= e($_POST['deadline'] ?? '') ?>" required>
  <button type="submit">Post</button>
</form>
<?php include 'footer.php'; ?>
