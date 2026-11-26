<?php require 'config.php';
if (empty($_SESSION['uid'])) { header('Location: login.php'); exit; }
$map = ['student' => 'student.php', 'company' => 'company.php', 'admin' => 'admin.php'];
header('Location: ' . $map[$_SESSION['role']]);
