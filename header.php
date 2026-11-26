<?php $role = $_SESSION['role'] ?? null; ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title ?? 'Placement System') ?> | Placement System</title>
  <link rel="stylesheet" href="css/main.css">
</head>
<body>
<a class="skip" href="#main">Skip to content</a>
<nav>
  <a class="brand" href="index.php"><img src="images/logo.jpg" alt=""> Acacia College</a>
  <a href="index.php">Home</a>
<?php if ($role === 'student'): ?>
  <a href="opportunities.php">Opportunities</a> <a href="student.php">My applications</a>
<?php elseif ($role === 'company'): ?>
  <a href="company.php">My opportunities</a> <a href="post_opportunity.php">Post opportunity</a>
<?php elseif ($role === 'admin'): ?>
  <a href="admin.php">Dashboard</a> <a href="admin_users.php">Verify accounts</a>
  <a href="admin_applications.php">Applications</a> <a href="reports.php">Reports</a>
<?php endif; ?>
<?php if ($role): ?>
  <a href="logout.php">Log out</a>
<?php else: ?>
  <a href="login.php">Log in</a> <a href="register.php">Register</a>
<?php endif; ?>
</nav>
<main id="main">
<?php foreach (($_SESSION['flash'] ?? []) as $f): ?>
  <p class="flash <?= e($f[0]) ?>"><?= e($f[1]) ?></p>
<?php endforeach; unset($_SESSION['flash']); ?>
