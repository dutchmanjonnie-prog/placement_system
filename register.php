<?php require 'config.php';
$type = (($_GET['type'] ?? 'student') === 'company') ? 'company' : 'student';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $email = trim($_POST['email'] ?? '');
    $pw = $_POST['password'] ?? '';
    $phone = trim($_POST['phone'] ?? '');
    $err = null;
    if ($type === 'student') {
        $a = trim($_POST['full_name'] ?? ''); $b = trim($_POST['admission_no'] ?? ''); $c = trim($_POST['course'] ?? '');
        if ($a === '' || $b === '' || $c === '' || $email === '') $err = 'Fill in all required fields.';
    } else {
        $a = trim($_POST['name'] ?? ''); $b = trim($_POST['location'] ?? '');
        if ($a === '' || $b === '' || $email === '') $err = 'Fill in all required fields.';
    }
    if (!$err && strlen($pw) < 8) $err = 'Password must be at least 8 characters';
    if (!$err) {
        try {
            $pdo->beginTransaction();
            if ($type === 'student') {
                $pdo->prepare('CALL register_student(?,?,?,?,?,?)')->execute([$email, $pw, $a, $b, $c, $phone]);
            } else {
                $pdo->prepare('CALL register_company(?,?,?,?,?)')->execute([$email, $pw, $a, $b, $phone]);
            }
            $pdo->commit();
            flash('Account created. You can log in after the administrator verifies it.', 'ok');
            header('Location: login.php'); exit;
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $err = db_message($e);
        }
    }
    http_response_code(400); flash($err);
}
$title = 'Register'; include 'header.php'; ?>
<h1><?= $type === 'student' ? 'Student registration' : 'Company registration' ?></h1>
<p><a href="register.php?type=student">Student</a> | <a href="register.php?type=company">Company</a></p>
<form method="post" action="register.php?type=<?= e($type) ?>">
  <?= csrf_field() ?>
<?php if ($type === 'student'): ?>
  <label for="full_name">Full name</label>
  <input id="full_name" name="full_name" maxlength="100" value="<?= e($_POST['full_name'] ?? '') ?>" required>
  <label for="admission_no">Admission number</label>
  <input id="admission_no" name="admission_no" maxlength="30" value="<?= e($_POST['admission_no'] ?? '') ?>" required>
  <label for="course">Course</label>
  <input id="course" name="course" maxlength="100" value="<?= e($_POST['course'] ?? '') ?>" required>
<?php else: ?>
  <label for="name">Organisation name</label>
  <input id="name" name="name" maxlength="100" value="<?= e($_POST['name'] ?? '') ?>" required>
  <label for="location">Location (town or area)</label>
  <input id="location" name="location" maxlength="100" value="<?= e($_POST['location'] ?? '') ?>" required>
<?php endif; ?>
  <label for="phone">Phone (optional)</label>
  <input id="phone" name="phone" type="tel" maxlength="15" value="<?= e($_POST['phone'] ?? '') ?>">
  <label for="email">Email</label>
  <input id="email" name="email" type="email" maxlength="100" value="<?= e($_POST['email'] ?? '') ?>" required>
  <label for="password">Password (8+ characters)</label>
  <input id="password" name="password" type="password" minlength="8" required>
  <button type="submit">Create account</button>
</form>
<?php include 'footer.php'; ?>
