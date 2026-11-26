<?php require 'config.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $email = strtolower(trim($_POST['email'] ?? ''));
    $pw = $_POST['password'] ?? '';
    $st = $pdo->prepare('SELECT id, role, verified, email FROM users WHERE email = ? AND password_hash = SHA2(CONCAT(salt, ?), 256)');
    $st->execute([$email, $pw]);
    $u = $st->fetch();
    if (!$u) {
        http_response_code(401); flash('Wrong email or password.');
    } elseif (!$u['verified']) {
        http_response_code(403); flash('Your account is waiting for administrator verification.');
    } else {
        session_regenerate_id(true);
        $_SESSION['uid'] = $u['id']; $_SESSION['role'] = $u['role']; $_SESSION['email'] = $u['email'];
        header('Location: dashboard.php'); exit;
    }
}
$title = 'Log in'; include 'header.php'; ?>
<h1>Log in</h1>
<form method="post" action="login.php">
  <?= csrf_field() ?>
  <label for="email">Email</label>
  <input id="email" name="email" type="email" required>
  <label for="password">Password</label>
  <input id="password" name="password" type="password" minlength="8" required>
  <button type="submit">Log in</button>
</form>
<?php include 'footer.php'; ?>
